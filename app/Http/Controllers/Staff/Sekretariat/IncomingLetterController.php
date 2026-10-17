<?php

namespace App\Http\Controllers\Staff\Sekretariat;

use App\Http\Controllers\Controller;
use App\Models\IncomingLetter;
use App\Models\IncomingLetterLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\IncomingLetterWorkflow;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Surat masuk: daftar (tab status + filter di database), catat, ubah, detail + riwayat + disposisi,
 * perubahan status (lewat IncomingLetterWorkflow), dan lampiran privat yang diunduh lewat controller berizin.
 */
class IncomingLetterController extends Controller
{
    private const FILTER_KEYS = ['q', 'status', 'priority', 'from', 'to'];

    public function index(Request $request)
    {
        $filters = $request->only(self::FILTER_KEYS);

        return view('staff.sekretariat.masuk.index', [
            'letters' => IncomingLetter::query()->with('recipient:id,name')->filter($filters)
                ->latest('received_date')->latest('id')->paginate(12)->withQueryString(),
            'filters' => $filters,
            'counts' => IncomingLetter::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create()
    {
        return view('staff.sekretariat.masuk.form', [
            'letter' => new IncomingLetter(['received_date' => today(), 'letter_date' => today(), 'priority' => 'normal']),
            'staff' => $this->staffOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);

        $letter = null;
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                $letter = DB::transaction(function () use ($data, $request) {
                    $letter = IncomingLetter::create($this->attributes($data, $request) + [
                        'agenda_number' => IncomingLetter::nextAgendaNumber((int) date('Y', strtotime($data['received_date']))),
                        'status' => 'new',
                        'created_by' => $request->user()->id,
                    ]);
                    IncomingLetterLog::create(['incoming_letter_id' => $letter->id, 'user_id' => $request->user()->id, 'from_status' => null, 'to_status' => 'new', 'note' => 'Surat dicatat']);

                    return $letter;
                });
                break;
            } catch (UniqueConstraintViolationException $e) {
                // Dua petugas mencatat bersamaan dan mendapat nomor agenda yang sama: ulangi dengan nomor berikutnya.
                if ($attempt === 5) {
                    throw $e;
                }
            }
        }

        AuditLogger::log('create', 'surat-masuk', $letter, 'Mencatat surat masuk '.$letter->agenda_number.' dari '.$letter->sender, ['subject' => $letter->subject]);

        return redirect()->route('staff.sekretariat.masuk.show', $letter)->with('success', 'Surat masuk dicatat dengan nomor agenda '.$letter->agenda_number.'.');
    }

    public function show(Request $request, IncomingLetter $letter)
    {
        $letter->load('recipient:id,name', 'creator:id,name');

        return view('staff.sekretariat.masuk.show', [
            'letter' => $letter,
            'logs' => $letter->logs()->with('user:id,name')->get(),
            'dispositions' => $letter->dispositions()->with('toUser:id,name', 'fromUser:id,name')->latest('id')->get(),
            'canManage' => (bool) $request->user()->hasPermission('mail.manage'),
        ]);
    }

    public function edit(IncomingLetter $letter)
    {
        abort_unless(in_array($letter->status, IncomingLetter::OPEN, true), 403, 'Surat yang sudah selesai atau diarsipkan tidak dapat diubah.');

        return view('staff.sekretariat.masuk.form', ['letter' => $letter, 'staff' => $this->staffOptions()]);
    }

    public function update(Request $request, IncomingLetter $letter): RedirectResponse
    {
        abort_unless(in_array($letter->status, IncomingLetter::OPEN, true), 403, 'Surat yang sudah selesai atau diarsipkan tidak dapat diubah.');

        $data = $this->validated($request, $letter);
        $attributes = $this->attributes($data, $request, $letter);

        $changes = [];
        foreach ($attributes as $key => $value) {
            $old = $letter->getRawOriginal($key);
            if (in_array($key, ['letter_date', 'received_date'], true)) {
                $old = $old ? substr((string) $old, 0, 10) : null;
            }
            if ((string) $old !== (string) $value) {
                $changes[$key] = ['dari' => $old, 'menjadi' => $value];
            }
        }
        unset($changes['attachment_path']); // jalur berkas internal tidak dicatat; nama berkas cukup

        $oldAttachment = $letter->attachment_path;
        $letter->update($attributes);
        if ($request->hasFile('attachment') && $oldAttachment && $oldAttachment !== $letter->attachment_path) {
            Storage::disk('local')->delete($oldAttachment);
        }

        AuditLogger::log('update', 'surat-masuk', $letter, 'Mengubah surat masuk '.$letter->agenda_number, ['changes' => $changes]);

        return redirect()->route('staff.sekretariat.masuk.show', $letter)->with('success', 'Surat masuk diperbarui.');
    }

    public function transition(Request $request, IncomingLetter $letter, IncomingLetterWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(IncomingLetter::STATUSES))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $workflow->transition($letter, $data['status'], $request->user(), $data['note'] ?? null);

        return back()->with('success', 'Status surat diubah menjadi "'.$letter->status_label.'".');
    }

    /** Unduh lampiran: hanya pemegang mail.view, melalui controller (berkas privat tidak punya URL publik). */
    public function attachment(IncomingLetter $letter)
    {
        abort_unless($letter->attachment_path && Storage::disk('local')->exists($letter->attachment_path), 404, 'Lampiran tidak ditemukan.');

        AuditLogger::log('download', 'surat-masuk', $letter, 'Mengunduh lampiran surat '.$letter->agenda_number);

        return Storage::disk('local')->download($letter->attachment_path, $letter->attachment_name ?: 'lampiran');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?IncomingLetter $current): array
    {
        return $request->validate([
            // Nomor surat yang sama dari pengirim yang sama dianggap duplikat.
            'letter_number' => ['required', 'string', 'max:100', Rule::unique('incoming_letters', 'letter_number')->where('sender', $request->input('sender'))->ignore($current?->id)],
            'sender' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date', 'before_or_equal:today'],
            'received_date' => ['required', 'date', 'after_or_equal:letter_date', 'before_or_equal:today'],
            'priority' => ['required', Rule::in(array_keys(IncomingLetter::PRIORITIES))],
            'required_action' => ['nullable', 'string', 'max:150'],
            'recipient_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['staff', 'kades'])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ], [
            'letter_number.unique' => 'Surat dengan nomor ini dari pengirim yang sama sudah tercatat.',
            'received_date.after_or_equal' => 'Tanggal diterima tidak boleh sebelum tanggal surat.',
            'attachment.max' => 'Lampiran maksimal 5 MB.',
            'attachment.mimes' => 'Lampiran harus berupa PDF, JPG, PNG, DOC, atau DOCX.',
        ], [
            'letter_number' => 'nomor surat', 'sender' => 'pengirim', 'subject' => 'perihal', 'letter_date' => 'tanggal surat',
            'received_date' => 'tanggal diterima', 'priority' => 'prioritas', 'required_action' => 'tindakan yang dibutuhkan',
            'recipient_id' => 'penerima', 'attachment' => 'lampiran',
        ]);
    }

    /** Kolom yang boleh diubah pengguna + lampiran baru (disk privat, nama acak). */
    private function attributes(array $data, Request $request, ?IncomingLetter $current = null): array
    {
        $attributes = collect($data)->except('attachment')->all();

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attributes['attachment_path'] = $file->storeAs('letters/incoming', Str::random(24).'.'.$file->getClientOriginalExtension(), 'local');
            $attributes['attachment_name'] = mb_substr($file->getClientOriginalName(), 0, 200);
        }

        return $attributes;
    }

    private function staffOptions()
    {
        return User::whereIn('role', ['staff', 'kades'])->orderBy('name')->get(['id', 'name']);
    }
}

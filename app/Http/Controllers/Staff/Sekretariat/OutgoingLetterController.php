<?php

namespace App\Http\Controllers\Staff\Sekretariat;

use App\Http\Controllers\Controller;
use App\Models\OutgoingLetter;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Surat keluar: Draft -> Diajukan -> Disetujui (nomor surat diberikan) | Ditolak (alasan wajib; dapat diperbaiki & diajukan lagi);
 * pengiriman hanya setelah disetujui. Pembuat tidak boleh menyetujui suratnya sendiri (kecuali Kepala Desa sebagai penandatangan).
 */
class OutgoingLetterController extends Controller
{
    private const FILTER_KEYS = ['q', 'approval', 'delivery', 'from', 'to'];

    public function index(Request $request)
    {
        $filters = $request->only(self::FILTER_KEYS);

        return view('staff.sekretariat.keluar.index', [
            'letters' => OutgoingLetter::query()->with('creator:id,name')->filter($filters)
                ->latest('letter_date')->latest('id')->paginate(12)->withQueryString(),
            'filters' => $filters,
            'counts' => OutgoingLetter::query()->selectRaw('approval_status, count(*) as total')->groupBy('approval_status')->pluck('total', 'approval_status'),
        ]);
    }

    public function create()
    {
        return view('staff.sekretariat.keluar.form', ['letter' => new OutgoingLetter(['letter_date' => today()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $letter = OutgoingLetter::create($this->attributes($request, $this->validated($request)) + [
            'created_by' => $request->user()->id, 'approval_status' => 'draft', 'delivery_status' => 'not_sent',
        ]);

        AuditLogger::log('create', 'surat-keluar', $letter, 'Membuat draft surat keluar ke '.$letter->destination, ['subject' => $letter->subject]);

        return redirect()->route('staff.sekretariat.keluar.show', $letter)->with('success', 'Draft surat keluar dibuat. Ajukan untuk persetujuan bila sudah siap.');
    }

    public function show(Request $request, OutgoingLetter $letter)
    {
        $letter->load('creator:id,name', 'approver:id,name');
        $user = $request->user();

        return view('staff.sekretariat.keluar.show', [
            'letter' => $letter,
            'canManage' => $user->hasPermission('mail.manage'),
            'canApprove' => $user->hasPermission('mail.approve') && ($letter->created_by !== $user->id || $user->isKades()),
            'ownLetter' => $letter->created_by === $user->id,
        ]);
    }

    public function edit(OutgoingLetter $letter)
    {
        abort_unless($letter->isEditable(), 403, 'Surat yang sudah diajukan atau disetujui tidak dapat diubah.');

        return view('staff.sekretariat.keluar.form', ['letter' => $letter]);
    }

    public function update(Request $request, OutgoingLetter $letter): RedirectResponse
    {
        abort_unless($letter->isEditable(), 403, 'Surat yang sudah diajukan atau disetujui tidak dapat diubah.');

        $attributes = $this->attributes($request, $this->validated($request));
        $oldAttachment = $letter->attachment_path;
        $letter->update($attributes);

        if ($request->hasFile('attachment') && $oldAttachment && $oldAttachment !== $letter->attachment_path) {
            Storage::disk('local')->delete($oldAttachment);
        }

        AuditLogger::log('update', 'surat-keluar', $letter, 'Mengubah surat keluar #'.$letter->id);

        return redirect()->route('staff.sekretariat.keluar.show', $letter)->with('success', 'Surat keluar diperbarui.');
    }

    public function submit(Request $request, OutgoingLetter $letter): RedirectResponse
    {
        abort_unless($letter->isEditable(), 403, 'Surat ini sudah diajukan atau disetujui.');

        $letter->update(['approval_status' => 'submitted', 'rejection_reason' => null]);
        AuditLogger::log('update', 'surat-keluar', $letter, 'Mengajukan surat keluar #'.$letter->id.' untuk persetujuan', ['to' => 'submitted']);

        return back()->with('success', 'Surat diajukan untuk persetujuan.');
    }

    public function approve(Request $request, OutgoingLetter $letter): RedirectResponse
    {
        $user = $request->user();
        abort_if($letter->created_by === $user->id && ! $user->isKades(), 403, 'Pembuat surat tidak dapat menyetujui suratnya sendiri.');

        if ($letter->approval_status !== 'submitted') {
            return back()->with('error', 'Hanya surat yang berstatus "Menunggu Persetujuan" yang dapat disetujui.');
        }

        // Nomor surat diberikan saat disetujui; indeks unik mencegah ganda bila dua persetujuan bersamaan (ulangi bila bentrok).
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                DB::transaction(fn () => $letter->update([
                    'approval_status' => 'approved', 'approved_by' => $user->id, 'approved_at' => now(), 'rejection_reason' => null,
                    'letter_number' => OutgoingLetter::nextLetterNumber((int) $letter->letter_date->format('Y')),
                ]));
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt === 5) {
                    throw $e;
                }
            }
        }

        AuditLogger::log('approve', 'surat-keluar', $letter, 'Menyetujui surat keluar '.$letter->letter_number, ['letter_number' => $letter->letter_number]);

        return back()->with('success', 'Surat disetujui dengan nomor '.$letter->letter_number.'.');
    }

    public function reject(Request $request, OutgoingLetter $letter): RedirectResponse
    {
        $user = $request->user();
        abort_if($letter->created_by === $user->id && ! $user->isKades(), 403, 'Pembuat surat tidak dapat menolak suratnya sendiri.');

        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['rejection_reason' => 'alasan penolakan']);

        if ($letter->approval_status !== 'submitted') {
            return back()->with('error', 'Hanya surat yang berstatus "Menunggu Persetujuan" yang dapat ditolak.');
        }

        $letter->update(['approval_status' => 'rejected', 'rejection_reason' => $data['rejection_reason'], 'approved_by' => $user->id, 'approved_at' => now()]);
        AuditLogger::log('reject', 'surat-keluar', $letter, 'Menolak surat keluar #'.$letter->id, ['reason' => $data['rejection_reason']]);

        return back()->with('success', 'Surat ditolak dan dikembalikan kepada pembuat untuk diperbaiki.');
    }

    public function send(Request $request, OutgoingLetter $letter): RedirectResponse
    {
        if ($letter->approval_status !== 'approved' || $letter->delivery_status === 'sent') {
            return back()->with('error', 'Hanya surat yang sudah disetujui dan belum dikirim yang dapat ditandai terkirim.');
        }

        $letter->update(['delivery_status' => 'sent', 'sent_at' => now()]);
        AuditLogger::log('update', 'surat-keluar', $letter, 'Menandai surat '.$letter->letter_number.' terkirim', ['to' => 'sent']);

        return back()->with('success', 'Surat ditandai terkirim.');
    }

    public function attachment(OutgoingLetter $letter)
    {
        abort_unless($letter->attachment_path && Storage::disk('local')->exists($letter->attachment_path), 404, 'Lampiran tidak ditemukan.');

        AuditLogger::log('download', 'surat-keluar', $letter, 'Mengunduh lampiran surat keluar #'.$letter->id);

        return Storage::disk('local')->download($letter->attachment_path, $letter->attachment_name ?: 'lampiran');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'destination' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'letter_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ], [
            'attachment.max' => 'Lampiran maksimal 5 MB.',
            'attachment.mimes' => 'Lampiran harus berupa PDF, JPG, PNG, DOC, atau DOCX.',
        ], ['destination' => 'tujuan', 'subject' => 'perihal', 'letter_date' => 'tanggal surat', 'attachment' => 'lampiran']);
    }

    /** @param  array<string, mixed>  $data */
    private function attributes(Request $request, array $data): array
    {
        $attributes = collect($data)->except('attachment')->all();

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attributes['attachment_path'] = $file->storeAs('letters/outgoing', Str::random(24).'.'.$file->getClientOriginalExtension(), 'local');
            $attributes['attachment_name'] = mb_substr($file->getClientOriginalName(), 0, 200);
        }

        return $attributes;
    }
}

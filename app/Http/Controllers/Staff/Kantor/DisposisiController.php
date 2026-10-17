<?php

namespace App\Http\Controllers\Staff\Kantor;

use App\Http\Controllers\Controller;
use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\TaskNotification;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\IncomingLetterWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Modul 4: Disposisi/Tugas Antarperangkat. store() sebelumnya TODO murni.
 * Sekarang benar-benar membuat record Disposition + TaskNotification agar
 * muncul di lonceng notifikasi topbar penerima tugas.
 */
class DisposisiController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'diterima');
        $query = Disposition::with('fromUser', 'toUser', 'related')->latest();

        $dispositions = $tab === 'dikirim'
            ? $query->where('from_user_id', Auth::id())->paginate(10)
            : $query->where('to_user_id', Auth::id())->paginate(10);

        return view('staff.kantor.disposisi.index', compact('dispositions', 'tab'));
    }

    public function create(Request $request)
    {
        return view('staff.kantor.disposisi.create', [
            'staffUsers' => User::whereIn('role', ['staff', 'kades'])->where('id', '!=', Auth::id())->orderBy('name')->get(),
            'relatedType' => $request->get('related_type'),
            'relatedId' => $request->get('related_id'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // Tujuan harus akun staff/kades (bukan warga) dan bukan diri sendiri.
            'to_user_id' => ['required', Rule::exists('users', 'id')->whereIn('role', ['staff', 'kades']), Rule::notIn([Auth::id()])],
            'subject' => 'required|string|max:255',
            'instruction' => 'nullable|string|max:5000',
            'due_date' => 'nullable|date',
            'related_type' => ['nullable', Rule::in(['complaint', 'letter_request', 'incoming_letter'])],
            'related_id' => 'nullable|integer',
        ]);

        $relatedMap = [
            'complaint' => \App\Models\Complaint::class,
            'letter_request' => \App\Models\LetterRequest::class,
            'incoming_letter' => IncomingLetter::class,
        ];
        // Izin yang dibutuhkan untuk mengaitkan disposisi ke objek tersebut (tanpa ini staf mana pun bisa mengutak-atik objek modul lain).
        $relatedPermission = ['complaint' => 'complaint.manage', 'letter_request' => 'service.manage', 'incoming_letter' => 'mail.manage'];

        $relatedKey = $validated['related_type'] ?? '';
        $relatedClass = $relatedMap[$relatedKey] ?? null;

        if ($relatedClass) {
            abort_unless($request->user()->hasPermission($relatedPermission[$relatedKey]), 403, 'Anda tidak berwenang mengaitkan disposisi ke data ini.');

            // Objek terkait harus benar-benar ada (sebelumnya id sembarang diterima begitu saja).
            $related = $relatedClass::find($validated['related_id'] ?? 0);
            if (! $related) {
                throw ValidationException::withMessages(['related_id' => 'Data terkait tidak ditemukan.']);
            }
            if ($related instanceof IncomingLetter && ! in_array($related->status, IncomingLetter::OPEN, true)) {
                throw ValidationException::withMessages(['related_id' => 'Surat ini sudah selesai atau diarsipkan, disposisi baru tidak dapat dibuat.']);
            }
        }

        // Disposisi, notifikasi tugas, dan (untuk surat masuk) perubahan status surat: satu transaksi.
        $disposition = DB::transaction(function () use ($validated, $relatedClass, $request) {
            $disposition = Disposition::create([
                'disposition_number' => 'DSP-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
                'from_user_id' => Auth::id(),
                'to_user_id' => $validated['to_user_id'],
                'related_type' => $relatedClass,
                'related_id' => $relatedClass ? $validated['related_id'] : null,
                'subject' => $validated['subject'],
                'instruction' => $validated['instruction'] ?? null,
                'status' => 'pending',
                'due_date' => $validated['due_date'] ?? null,
            ]);

            TaskNotification::create([
                'user_id' => $validated['to_user_id'],
                'notifiable_type' => Disposition::class,
                'notifiable_id' => $disposition->id,
                'title' => 'Disposisi Baru: '.$disposition->subject,
                'message' => $disposition->instruction ?? 'Anda mendapat tugas baru dari '.Auth::user()->name,
                'due_date' => $disposition->due_date,
            ]);

            if ($relatedClass === IncomingLetter::class) {
                app(IncomingLetterWorkflow::class)->onDispositionCreated(IncomingLetter::findOrFail($validated['related_id']), $request->user());
            }

            return $disposition;
        });

        AuditLogger::log('create', 'disposisi', $disposition, 'Disposisi '.$disposition->disposition_number.' dikirim ke user #'.$validated['to_user_id'], [
            'related_type' => $relatedClass ? class_basename($relatedClass) : null,
            'related_id' => $relatedClass ? $validated['related_id'] : null,
        ]);

        return redirect()->route('staff.kantor.disposisi.index')->with('success', 'Disposisi terkirim ke '.User::find($validated['to_user_id'])->name);
    }

    /**
     * Hanya penerima, pengirim, atau Kepala Desa yang boleh mengubah status (sebelumnya SIAPA PUN dengan
     * izin dashboard.view dapat mengubah disposisi orang lain - IDOR). Transisi divalidasi di backend.
     */
    public function updateStatus(Request $request, Disposition $disposition)
    {
        $user = Auth::user();
        abort_unless(
            $disposition->to_user_id === $user->id || $disposition->from_user_id === $user->id || $user->isKades(),
            403,
            'Anda tidak berwenang mengubah disposisi ini.'
        );

        $validated = $request->validate(['status' => 'required|in:pending,in_progress,done,rejected']);

        $allowed = ['pending' => ['in_progress', 'done', 'rejected'], 'in_progress' => ['done', 'rejected'], 'done' => [], 'rejected' => []];
        if ($validated['status'] !== $disposition->status && ! in_array($validated['status'], $allowed[$disposition->status] ?? [], true)) {
            return back()->with('error', 'Perubahan status dari "'.$disposition->status.'" ke "'.$validated['status'].'" tidak diizinkan.');
        }

        $from = $disposition->status;
        $disposition->update(array_merge($validated, [
            'completed_at' => $validated['status'] === 'done' ? now() : $disposition->completed_at,
        ]));

        if ($validated['status'] === 'done') {
            TaskNotification::where('notifiable_type', Disposition::class)
                ->where('notifiable_id', $disposition->id)
                ->update(['is_completed' => true, 'completed_at' => now()]);
        }

        AuditLogger::log('update', 'disposisi', $disposition, 'Status disposisi '.$disposition->disposition_number.': '.$from.' -> '.$validated['status']);

        return back()->with('success', 'Status disposisi diperbarui.');
    }
}

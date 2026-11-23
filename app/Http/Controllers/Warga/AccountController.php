<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\LetterRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * "Akun Saya" (role warga): ringkasan pengaduan & permohonan milik sendiri, notifikasi,
 * profil, ganti email/kata sandi.
 *
 * Kepemilikan SELALU diperiksa lewat user_id akun yang login. Data milik warga lain (atau data
 * tanpa akun) dijawab 404 — bukan 403 — agar keberadaannya tidak bisa ditebak.
 */
class AccountController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        return view('warga.akun.dashboard', [
            'user' => $user,
            'complaints' => Complaint::where('user_id', $user->id)->latest('submitted_at')->limit(20)->get(),
            'letters' => LetterRequest::with('letterType')->where('user_id', $user->id)->latest('submitted_at')->limit(20)->get(),
            'notifications' => $user->notifications()->latest()->limit(8)->get(),
        ]);
    }

    /** Detail pengaduan milik sendiri + seluruh tanggapan petugas (tanpa nama petugas). */
    public function complaint(Request $request, Complaint $complaint)
    {
        abort_unless($complaint->user_id === $request->user()->id, 404);

        // Menandai notifikasi pengaduan ini sebagai terbaca saat dibuka.
        $request->user()->unreadNotifications
            ->filter(fn ($n) => ($n->data['url'] ?? null) === route('warga.pengaduan.show', $complaint))
            ->each->markAsRead();

        return view('warga.akun.pengaduan', [
            'complaint' => $complaint->load('responses'),
            'categories' => ComplaintController::CATEGORIES,
        ]);
    }

    /** Detail permohonan surat milik sendiri (tampilan sama dengan halaman cek status). */
    public function letter(Request $request, LetterRequest $letterRequest)
    {
        abort_unless($letterRequest->user_id === $request->user()->id, 404);

        return view('warga.layanan.status', [
            'letterRequest' => $letterRequest->load(['letterType', 'logs', 'notifications']),
            'searched' => true,
        ]);
    }

    public function profile(Request $request)
    {
        return view('warga.akun.profil', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone_number' => ['nullable', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone_number.regex' => 'Nomor HP tidak valid.',
        ]);

        $request->user()->forceFill([
            'name' => trim(strip_tags($validated['name'])),
            'phone_number' => filled($validated['phone_number'] ?? null) ? Phone::normalize($validated['phone_number']) : null,
        ])->save();

        return back()->with('success', 'Profil diperbarui.');
    }

    /**
     * Ganti email = ganti tujuan balasan desa, jadi wajib kata sandi saat ini dan email baru
     * harus diverifikasi ulang (balasan berhenti dikirim sampai terverifikasi).
     */
    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190', 'unique:users,email,'.$user->id],
            'confirm_password' => ['required', 'string'],
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'confirm_password.required' => 'Masukkan kata sandi saat ini untuk mengubah email.',
        ]);

        if (! Hash::check($validated['confirm_password'], (string) $user->password)) {
            return back()->withErrors(['confirm_password' => 'Kata sandi saat ini salah.']);
        }

        if ($validated['email'] === strtolower((string) $user->email)) {
            return back()->with('info', 'Email tidak berubah.');
        }

        $user->forceFill([
            'email' => $validated['email'],
            'email_verified_at' => config('portal.warga.require_email_verification') ? null : now(),
        ])->save();

        AuditLogger::log('email_changed', 'auth', $user, 'Email akun warga diubah', [], $user);

        $note = '';
        if (! $user->hasVerifiedEmail()) {
            try {
                $user->sendEmailVerificationNotification();
                $note = ' Kami mengirim email verifikasi ke alamat baru.';
            } catch (\Throwable $e) {
                report($e);
                $note = ' Email verifikasi gagal dikirim; gunakan tombol kirim ulang.';
            }
        }

        return back()->with('success', 'Email diperbarui.'.$note);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], (string) $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini salah.']);
        }

        $user->forceFill(['password' => $validated['password']])->save();
        AuditLogger::log('password_changed', 'auth', $user, 'Kata sandi akun warga diubah', [], $user);

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }
}

<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Modul Akun. Sebelumnya belum ada logic sama sekali di Project A (route
 * hanya menampilkan form). PIN & password sekarang benar-benar di-hash
 * lewat cast model 'hashed' (lihat User::casts()).
 */
class AccountController extends Controller
{
    public function edit()
    {
        return view('staff.akun.ubah-password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->with('error', 'Password saat ini salah.');
        }

        $user->update(['password' => $request->password]); // Cast 'hashed' otomatis meng-hash.

        return back()->with('success', 'Password berhasil diperbarui.');
    }

    public function updatePin(Request $request)
    {
        $request->validate(['pin' => 'required|numeric|digits_between:4,6']);

        Auth::user()->update(['pin' => $request->pin]); // Cast 'hashed' otomatis meng-hash.

        return back()->with('success', 'PIN berhasil diperbarui.');
    }
}

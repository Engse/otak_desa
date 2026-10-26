<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\VillageOfficial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Setiap perangkat desa (staff/kades) dapat mengedit profil publik mereka
 * yang tampil di halaman Perangkat Desa portal warga.
 *
 * Profil disimpan di tabel village_officials dengan relasi user_id.
 * Satu akun = satu baris village_officials (dibuat otomatis jika belum ada).
 */
class ProfileController extends Controller
{
    /** Tampilkan form edit profil. */
    public function edit()
    {
        $user    = Auth::user();
        $official = VillageOfficial::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name'         => $user->name,
                'position'     => $user->staffRole?->name ?? 'Perangkat Desa',
                'order_number' => 99,
                'is_active'    => true,
            ]
        );

        return view('staff.akun.profil', compact('official'));
    }

    /** Simpan perubahan profil. */
    public function update(Request $request)
    {
        $user     = Auth::user();
        $official = VillageOfficial::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name'         => $user->name,
                'position'     => $user->staffRole?->name ?? 'Perangkat Desa',
                'order_number' => 99,
                'is_active'    => true,
            ]
        );

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'title'         => ['nullable', 'string', 'max:80'],
            'position'      => ['required', 'string', 'max:120'],
            'period'        => ['nullable', 'string', 'max:60'],
            'phone'         => ['nullable', 'string', 'max:60'],
            'email_official'=> ['nullable', 'email', 'max:120'],
            'office_hours'  => ['nullable', 'string', 'max:200'],
            'vision'        => ['nullable', 'string', 'max:600'],
            'mission'       => ['nullable', 'string', 'max:2000'],
            'bio'           => ['nullable', 'string', 'max:600'],
            'is_active'     => ['boolean'],
            'photo'         => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        // Handle foto profil
        if ($request->hasFile('photo')) {
            // Hapus foto lama
            if ($official->photo_path) {
                Storage::disk('public')->delete($official->photo_path);
            }
            $path = $request->file('photo')->store('officials', 'public');
            $validated['photo_path'] = $path;
        }

        // Hapus 'photo' dari validated agar tidak masuk ke kolom (sudah diproses jadi photo_path)
        unset($validated['photo']);

        $official->update($validated);

        return back()->with('success', 'Profil publik berhasil diperbarui dan akan tampil di halaman Perangkat Desa.');
    }
}

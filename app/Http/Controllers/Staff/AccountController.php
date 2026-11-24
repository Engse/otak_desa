<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Akun. Sebelumnya belum ada logic sama sekali di Project A (route
 * hanya menampilkan form). PIN & password sekarang benar-benar di-hash
 * lewat cast model 'hashed' (lihat User::casts()).
 */
class AccountController extends Controller
{
    public function profile()
    {
        $user = Auth::user();
        $official = $user->villageOfficial ?: VillageOfficial::where('user_id', $user->id)->first();

        return view('staff.akun.profil', compact('user', 'official'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'office_address' => ['nullable', 'string', 'max:500'],
            'period' => ['nullable', 'string', 'max:100'],
            'vision' => ['nullable', 'string', 'max:2000'],
            'missions' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('officials', 'public');

            // Salin langsung ke public/storage agar dapat diakses web server di Windows/OneDrive tanpa ketergantungan symlink
            try {
                $publicDir = public_path('storage/officials');
                if (! file_exists($publicDir)) {
                    @mkdir($publicDir, 0755, true);
                }
                @copy(storage_path('app/public/'.$photoPath), public_path('storage/'.$photoPath));
            } catch (\Throwable $e) {}

            if (Schema::hasColumn('users', 'photo_path')) {
                $user->photo_path = $photoPath;
            }
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        if (Schema::hasColumn('users', 'phone_number')) {
            $user->phone_number = $validated['phone_number'] ?? null;
        }
        if (Schema::hasColumn('users', 'office_address')) {
            $user->office_address = $validated['office_address'] ?? null;
        }
        if (Schema::hasColumn('users', 'period')) {
            $user->period = $validated['period'] ?? null;
        }
        if (Schema::hasColumn('users', 'vision')) {
            $user->vision = $validated['vision'] ?? null;
        }
        if (Schema::hasColumn('users', 'missions')) {
            $user->missions = $validated['missions'] ?? null;
        }
        $user->save();

        // Sinkronisasi otomatis ke Struktur Pemerintahan Desa (VillageOfficial)
        $position = $user->staffRole?->name ?? ($user->isKades() ? 'Kepala Desa' : 'Perangkat Desa');

        $official = VillageOfficial::where('user_id', $user->id)->first();
        if (! $official && $user->isKades()) {
            $official = VillageOfficial::where('position', 'like', '%Kepala Desa%')->first();
        }
        if (! $official) {
            $official = VillageOfficial::whereNull('user_id')->where('position', $position)->first();
        }
        if (! $official) {
            $official = new VillageOfficial();
            $official->order_number = $user->isKades() ? 1 : ((VillageOfficial::max('order_number') ?? 1) + 1);
        }

        $official->user_id = $user->id;
        $official->name = $user->name;
        $official->position = $position;
        if ($photoPath) {
            $official->photo_path = $photoPath;
        } elseif (! empty($user->photo_path)) {
            $official->photo_path = $user->photo_path;
        }
        if (Schema::hasColumn('village_officials', 'email')) {
            $official->email = $user->email;
        }
        if (Schema::hasColumn('village_officials', 'phone_number')) {
            $official->phone_number = $user->phone_number;
        }
        if (Schema::hasColumn('village_officials', 'office_address')) {
            $official->office_address = $user->office_address;
        }
        if (Schema::hasColumn('village_officials', 'period')) {
            $official->period = $user->period;
        }
        if (Schema::hasColumn('village_officials', 'vision')) {
            $official->vision = $user->vision;
        }
        if (Schema::hasColumn('village_officials', 'missions')) {
            $official->missions = $user->missions;
        }
        $official->is_active = true;
        $official->save();

        // Bila Kepala Desa memperbarui visi & misi, sinkronkan juga ke Profil Resmi Desa
        if ($user->isKades()) {
            $villageProfile = VillageProfile::current();
            if ($villageProfile->exists) {
                if (! empty($validated['vision'])) {
                    $villageProfile->vision = $validated['vision'];
                }
                if (! empty($validated['missions'])) {
                    $lines = array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $validated['missions'])));
                    $villageProfile->missions = array_values($lines);
                }
                $villageProfile->save();
            }
        }

        return back()->with('success', 'Profil berhasil disimpan dan telah disinkronkan ke halaman Struktur Pemerintahan Desa.');
    }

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

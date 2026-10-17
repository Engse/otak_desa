{{-- Daftar pengguna staf (hanya-baca). Tidak menampilkan password/PIN. $users, $roles, $q, $roleId, $lastActivity (user_id => waktu) --}}
@extends('layouts.app', ['title' => 'Daftar Pengguna'])

@section('content')
    @php $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none'; @endphp

    <x-ui.page-header title="Daftar Pengguna" description="Akun staf dan jabatannya. Halaman ini hanya-baca; password dan PIN tidak pernah ditampilkan."
        :breadcrumbs="[['Pengguna & Akses'], ['Daftar Pengguna']]">
        <x-slot:actions>
            @if(auth()->user()->hasPermission('roles.manage'))
                <a href="{{ route('staff.peran.index') }}" class="btn-s btn-s-outline"><i data-lucide="shield-check" class="w-4 h-4" aria-hidden="true"></i> Peran &amp; Izin</a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.alert type="info" class="mb-5">Pembuatan, perubahan, dan penonaktifan akun belum tersedia di antarmuka ini. Akun demo dibuat oleh seeder.</x-ui.alert>

    <form method="GET" action="{{ route('staff.pengguna.index') }}" class="panel p-4 mb-5 flex flex-wrap items-end gap-3" aria-label="Cari pengguna">
        <div class="flex-1 min-w-[14rem]">
            <label for="u-q" class="block text-xs font-semibold text-slate-500 mb-1">Cari nama atau email</label>
            <input id="u-q" type="search" name="q" value="{{ $q }}" class="{{ $field }}">
        </div>
        <div>
            <label for="u-role" class="block text-xs font-semibold text-slate-500 mb-1">Jabatan</label>
            <select id="u-role" name="role" class="{{ $field }}">
                <option value="">Semua jabatan</option>
                @foreach($roles as $role)<option value="{{ $role->id }}" @selected($roleId === $role->id)>{{ $role->name }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn-s btn-s-primary"><i data-lucide="search" class="w-4 h-4" aria-hidden="true"></i> Terapkan</button>
        <a href="{{ route('staff.pengguna.index') }}" class="btn-s btn-s-outline">Reset</a>
        <p class="text-sm text-slate-500 ml-auto" role="status">{{ number_format($users->total(), 0, ',', '.') }} pengguna</p>
    </form>

    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Daftar pengguna staf</caption>
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr><th scope="col" class="px-4 py-3">Nama</th><th scope="col" class="px-4 py-3">Email</th><th scope="col" class="px-4 py-3">Jabatan</th><th scope="col" class="px-4 py-3">Aktivitas terakhir tercatat</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($users as $user)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $user->name }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $user->email }}</td>
                            <td class="px-4 py-3">{{ $user->role === 'kades' ? 'Kepala Desa' : ($user->staffRole?->name ?? '—') }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ isset($lastActivity[$user->id]) ? \Illuminate\Support\Carbon::parse($lastActivity[$user->id])->diffForHumans() : 'Belum ada' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-ui.empty-state icon="users" title="Tidak ada pengguna yang cocok" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())<div class="px-4 py-4 border-t border-slate-100 dark:border-white/10">{{ $users->links() }}</div>@endif
    </div>
@endsection

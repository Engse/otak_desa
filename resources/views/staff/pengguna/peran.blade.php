{{-- Matriks jabatan x izin (hanya-baca; dibaca dari database). $roles (dengan permissions & users_count), $permissions, $modules --}}
@extends('layouts.app', ['title' => 'Peran & Izin'])

@section('content')
    @php $totalPermissions = $permissions->count(); @endphp

    <x-ui.page-header title="Peran & Izin" description="Izin tiap jabatan sebagaimana tersimpan di database dan ditegakkan di backend. Halaman ini hanya-baca."
        :breadcrumbs="[['Pengguna & Akses'], ['Peran & Izin']]">
        <x-slot:actions>
            @if(auth()->user()->hasPermission('users.manage'))
                <a href="{{ route('staff.pengguna.index') }}" class="btn-s btn-s-outline"><i data-lucide="users" class="w-4 h-4" aria-hidden="true"></i> Daftar Pengguna</a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.alert type="info" class="mb-5">
        Kepala Desa memegang seluruh izin (juga secara kode). Mengubah izin dilakukan lewat <code>PermissionSeeder</code> (lihat <code>docs/RBAC.md</code>);
        editor izin di antarmuka belum tersedia.
    </x-ui.alert>

    <section class="panel p-5 mb-6" aria-labelledby="ringkas">
        <h3 id="ringkas" class="font-display font-semibold text-base mb-3">Ringkasan jabatan</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Jumlah izin dan pengguna per jabatan</caption>
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500"><tr><th scope="col" class="py-2 pr-4">Jabatan</th><th scope="col" class="py-2 pr-4 text-right">Izin</th><th scope="col" class="py-2 text-right">Pengguna</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @foreach($roles as $role)
                        <tr>
                            <td class="py-2 pr-4 font-semibold">{{ $role->name }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ $role->slug === 'kepala-desa' ? $totalPermissions : $role->permissions->count() }} / {{ $totalPermissions }}</td>
                            <td class="py-2 text-right tabular-nums">{{ $role->users_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @foreach($modules as $module => $items)
        <section class="panel p-5 mb-6" aria-labelledby="mod-{{ $module }}">
            <h3 id="mod-{{ $module }}" class="font-display font-semibold text-base mb-3">Modul: {{ $module }}</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">Izin modul {{ $module }} per jabatan</caption>
                    <thead class="text-left text-xs text-slate-500">
                        <tr>
                            <th scope="col" class="py-2 pr-4">Jabatan</th>
                            @foreach($items as $permission)
                                <th scope="col" class="py-2 px-2 text-center font-semibold" title="{{ $permission->name }}"><code class="text-xs font-medium">{{ $permission->slug }}</code></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @foreach($roles as $role)
                            <tr>
                                <th scope="row" class="py-2 pr-4 text-left font-semibold whitespace-nowrap">{{ $role->name }}</th>
                                @foreach($items as $permission)
                                    @php $has = $role->slug === 'kepala-desa' || $role->permissions->contains('id', $permission->id); @endphp
                                    <td class="py-2 px-2 text-center">
                                        @if($has)<span class="text-emerald-600 font-bold" aria-label="Diizinkan">✓</span>@else<span class="text-slate-300" aria-label="Tidak diizinkan">–</span>@endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-slate-500 mt-3">{{ $items->map(fn ($p) => $p->slug.' = '.$p->name)->implode('; ') }}</p>
        </section>
    @endforeach
@endsection

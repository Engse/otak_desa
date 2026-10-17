@extends('layouts.app', ['title' => 'Audit Log'])

@section('content')
@php
    $actionStyle = [
        'login' => 'bg-emerald-100 text-emerald-700', 'logout' => 'bg-slate-100 text-slate-600', 'login_failed' => 'bg-rose-100 text-rose-700', 'login_blocked' => 'bg-rose-100 text-rose-700',
        'create' => 'bg-sky-100 text-sky-700', 'update' => 'bg-amber-100 text-amber-800', 'delete' => 'bg-rose-100 text-rose-700', 'publish' => 'bg-emerald-100 text-emerald-700',
        'download' => 'bg-indigo-100 text-indigo-700', 'view' => 'bg-slate-100 text-slate-600', 'view_sensitive' => 'bg-orange-100 text-orange-700', 'ai_query' => 'bg-violet-100 text-violet-700', 'denied' => 'bg-rose-100 text-rose-700',
    ];
@endphp
<div class="mb-6"><h2 class="font-display text-2xl font-extrabold">Audit Log</h2><p class="text-sm text-slate-500">Jejak aktivitas penting: siapa, apa, di modul mana, dari IP mana, kapan. Tidak dapat diubah dari aplikasi.</p></div>

<form method="GET" class="panel p-4 grid sm:grid-cols-4 gap-3 mb-5">
    <input name="q" value="{{ request('q') }}" placeholder="Cari pengguna / deskripsi / IP…" class="sm:col-span-2 rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm outline-none focus:border-sky-500">
    <select name="module" class="rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2.5 text-sm"><option value="">Semua modul</option>@foreach($modules as $module)<option value="{{ $module }}" @selected(request('module') === $module)>{{ $module }}</option>@endforeach</select>
    <div class="flex gap-2"><select name="action" class="flex-1 rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2.5 text-sm"><option value="">Semua aksi</option>@foreach($actions as $action)<option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>@endforeach</select><button class="btn-s btn-s-primary">Filter</button></div>
</form>

<div class="panel overflow-hidden"><div class="overflow-x-auto scroll-thin">
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-500"><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Pengguna</th><th class="px-5 py-3">Aksi</th><th class="px-5 py-3">Modul</th><th class="px-5 py-3">Keterangan</th><th class="px-5 py-3">IP</th></tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @forelse($logs as $log)
                <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                    <td class="px-5 py-3 whitespace-nowrap text-slate-500">{{ $log->created_at->translatedFormat('d M Y H:i:s') }}</td>
                    <td class="px-5 py-3 whitespace-nowrap font-semibold">{{ $log->user_name ?: 'Publik / sistem' }}</td>
                    <td class="px-5 py-3 whitespace-nowrap"><span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $actionStyle[$log->action] ?? 'bg-slate-100 text-slate-600' }}">{{ $log->action }}</span></td>
                    <td class="px-5 py-3 whitespace-nowrap">{{ $log->module }}</td>
                    <td class="px-5 py-3 max-w-md truncate" title="{{ $log->description }}">{{ $log->description }}@if($log->record_type)<span class="text-xs text-slate-400"> · {{ $log->record_type }}#{{ $log->record_id }}</span>@endif</td>
                    <td class="px-5 py-3 whitespace-nowrap font-mono text-xs text-slate-500">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state icon="shield-check" title="Belum ada catatan" description="Aktivitas penting akan tercatat di sini." /></td></tr>
            @endforelse
        </tbody>
    </table>
</div><div class="px-5 py-4 border-t border-slate-100 dark:border-white/5">{{ $logs->links() }}</div></div>
@endsection

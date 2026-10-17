@extends('layouts.app', ['title' => 'Notifikasi'])

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div><h2 class="font-display text-2xl font-extrabold">Notifikasi</h2><p class="text-sm text-slate-500">Berita menunggu review, pengaduan & permohonan baru, tugas mendekati tenggat.</p></div>
    <form method="POST" action="{{ route('staff.notifikasi.read-all') }}">@csrf<button class="btn-s btn-s-outline">Tandai semua dibaca</button></form>
</div>

<div class="panel divide-y divide-slate-100 dark:divide-white/5">
    @forelse($notifications as $notification)
        <form method="POST" action="{{ route('staff.notifikasi.read', $notification->id) }}">@csrf
            <button type="submit" class="w-full text-left px-5 py-4 flex items-start gap-4 hover:bg-slate-50 dark:hover:bg-white/5 {{ $notification->read_at ? 'opacity-60' : '' }}">
                <span class="mt-1 w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $notification->read_at ? 'bg-slate-300' : 'bg-sky-500' }}"></span>
                <span class="flex-1"><span class="block font-semibold">{{ $notification->data['title'] ?? 'Notifikasi' }}</span><span class="block text-sm text-slate-500">{{ $notification->data['message'] ?? '' }}</span><span class="block text-xs text-slate-400 mt-1">{{ $notification->created_at->diffForHumans() }}</span></span>
            </button>
        </form>
    @empty
        <x-ui.empty-state icon="bell-off" title="Tidak ada notifikasi" description="Notifikasi baru akan muncul di sini." />
    @endforelse
</div>
<div class="mt-5">{{ $notifications->links() }}</div>
@endsection

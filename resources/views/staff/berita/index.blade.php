@extends('layouts.app', ['title' => 'Berita'])

@section('content')
@php
    $user = auth()->user();
    $statusStyle = ['draft' => 'bg-slate-100 text-slate-600', 'review' => 'bg-amber-100 text-amber-800', 'published' => 'bg-emerald-100 text-emerald-700', 'archived' => 'bg-slate-200 text-slate-500'];
@endphp

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="font-display text-2xl font-bold">Berita Desa</h2>
        <p class="text-sm text-slate-500">Alur: Draft → Review → Terbit → Arsip. Hanya yang berstatus <strong>Terbit</strong> tampil di website warga.</p>
    </div>
    @if($user->hasPermission('news.create'))
        <a href="{{ route('staff.berita.create') }}" class="btn-s btn-s-primary !py-3 !px-6 text-base"><i data-lucide="plus" class="w-5 h-5"></i> BUAT BERITA BARU</a>
    @endif
</div>

<div class="flex flex-wrap gap-2 mb-5">
    <a href="{{ route('staff.berita.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold {{ ! request('status') ? 'bg-sky-600 text-white' : 'bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10' }}">Semua <span class="opacity-70">({{ $counts->sum() }})</span></a>
    @foreach(\App\Models\News::STATUSES as $key => $label)
        <a href="{{ route('staff.berita.index', ['status' => $key]) }}" class="px-4 py-2 rounded-full text-sm font-semibold {{ request('status') === $key ? 'bg-sky-600 text-white' : 'bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10' }}">{{ $label }} <span class="opacity-70">({{ $counts[$key] ?? 0 }})</span></a>
    @endforeach
</div>

<form method="GET" class="panel p-4 flex flex-wrap gap-3 mb-5">
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <input name="q" value="{{ request('q') }}" placeholder="Cari judul atau ringkasan…" class="flex-1 min-w-[12rem] rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm outline-none focus:border-sky-500">
    <select name="kategori" class="rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2.5 text-sm">
        <option value="">Semua kategori</option>
        @foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) request('kategori') === (string) $category->id)>{{ $category->name }}</option>@endforeach
    </select>
    <button class="btn-s btn-s-outline">Terapkan</button>
</form>

<div class="panel overflow-hidden">
    <div class="overflow-x-auto scroll-thin">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-500"><th class="px-5 py-3">Berita</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Penulis</th><th class="px-5 py-3">Diubah</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                @forelse($newsList as $item)
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                        <td class="px-5 py-3.5 max-w-md">
                            <div class="flex items-center gap-3">
                                <div class="w-14 h-10 rounded-lg bg-slate-100 overflow-hidden flex-shrink-0">@if($item->thumb_url)<img src="{{ $item->thumb_url }}" alt="" class="w-full h-full object-cover">@endif</div>
                                <div class="min-w-0"><a href="{{ route('staff.berita.edit', $item->id) }}" class="font-semibold hover:text-sky-600 line-clamp-1">{{ $item->title }}</a>
                                    <p class="text-xs text-slate-400">@if($item->ai_generated)<span class="text-violet-500">✨ dibantu AI · </span>@endif{{ $item->read_time }} mnt baca @if($item->status === 'published') · {{ number_format($item->views_count, 0, ',', '.') }} dibaca @endif</p></div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">{{ $item->category_label }}</td>
                        <td class="px-5 py-3.5 whitespace-nowrap"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusStyle[$item->status] ?? '' }}">{{ $item->status_label }}</span>@if($item->status === 'published' && $item->published_at?->isFuture())<span class="block text-xs font-medium text-amber-600 mt-1">Terjadwal {{ $item->published_at->translatedFormat('d M H:i') }}</span>@endif</td>
                        <td class="px-5 py-3.5 whitespace-nowrap">{{ $item->author_label }}</td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-slate-500">{{ $item->updated_at->diffForHumans() }}</td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                <a href="{{ route('staff.berita.preview', $item->id) }}" target="_blank" class="btn-s btn-s-outline !py-1.5 !px-3 text-xs">Pratinjau</a>
                                <a href="{{ route('staff.berita.edit', $item->id) }}" class="btn-s btn-s-outline !py-1.5 !px-3 text-xs">Edit</a>
                                @if($item->status === 'draft' && $user->hasAnyPermission(['news.edit', 'news.create']))
                                    <form method="POST" action="{{ route('staff.berita.status', $item->id) }}">@csrf @method('PATCH')<input type="hidden" name="action" value="submit_review"><button class="btn-s btn-s-outline !py-1.5 !px-3 text-xs">Ajukan Review</button></form>
                                @endif
                                @if($item->status === 'review' && $user->hasAnyPermission(['news.review', 'news.publish']))
                                    <form method="POST" action="{{ route('staff.berita.status', $item->id) }}">@csrf @method('PATCH')<input type="hidden" name="action" value="return_draft"><button class="btn-s btn-s-outline !py-1.5 !px-3 text-xs">Kembalikan</button></form>
                                @endif
                                @if(in_array($item->status, ['draft', 'review']) && $user->hasPermission('news.publish'))
                                    <form method="POST" action="{{ route('staff.berita.status', $item->id) }}">@csrf @method('PATCH')<input type="hidden" name="action" value="publish"><button class="btn-s btn-s-success !py-1.5 !px-3 text-xs">Terbitkan</button></form>
                                @endif
                                @if($item->status === 'published' && $user->hasPermission('news.publish'))
                                    <form method="POST" action="{{ route('staff.berita.status', $item->id) }}" onsubmit="return confirm('Arsipkan berita ini? Berita tidak akan tampil lagi di website warga.')">@csrf @method('PATCH')<input type="hidden" name="action" value="archive"><button class="btn-s btn-s-outline !py-1.5 !px-3 text-xs">Arsipkan</button></form>
                                @endif
                                @if($user->hasPermission('news.delete'))
                                    <form method="POST" action="{{ route('staff.berita.destroy', $item->id) }}" onsubmit="return confirm('Hapus berita ini?')">@csrf @method('DELETE')<button class="btn-s btn-s-danger !py-1.5 !px-3 text-xs">Hapus</button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-ui.empty-state icon="newspaper" title="Belum ada berita" description="Klik tombol BUAT BERITA BARU untuk memulai." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-4 border-t border-slate-100 dark:border-white/5">{{ $newsList->links() }}</div>
</div>
@endsection

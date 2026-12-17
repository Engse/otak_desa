@extends('layouts.app', ['title' => 'Media Library'])

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div><h2 class="font-display text-2xl font-bold">Media Library</h2><p class="text-sm text-slate-500">Semua gambar yang diunggah. Pakai ulang di berita tanpa mengunggah lagi.</p></div>
    <form method="POST" action="{{ route('staff.media.store') }}" enctype="multipart/form-data" class="flex items-center gap-2" x-data>
        @csrf
        <label class="btn-s btn-s-primary cursor-pointer"><i data-lucide="upload" class="w-4 h-4"></i> Unggah Gambar
            <input type="file" name="files[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" @change="$el.form.submit()">
        </label>
    </form>
</div>

<form method="GET" class="panel p-4 mb-5 flex gap-3">
    <input name="q" value="{{ $term }}" placeholder="Cari nama berkas atau teks alternatif…" class="flex-1 rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm outline-none focus:border-sky-500">
    <button class="btn-s btn-s-outline">Cari</button>
</form>

@if($files->isEmpty())
    <div class="panel"><x-ui.empty-state icon="images" title="Belum ada gambar" description="Unggah gambar pertama Anda (JPG, PNG, WEBP, GIF · maks 4 MB)." /></div>
@else
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
        @foreach($files as $file)
            <div class="panel overflow-hidden flex flex-col" x-data="{ copied: false }">
                <a href="{{ $file->url }}" target="_blank" class="block aspect-[4/3] bg-slate-100 dark:bg-white/5"><img src="{{ $file->url }}" alt="{{ $file->alt_text ?: $file->original_name }}" loading="lazy" class="w-full h-full object-cover"></a>
                <div class="p-3 text-xs flex-1 flex flex-col gap-2">
                    <p class="font-semibold truncate" title="{{ $file->original_name }}">{{ $file->original_name }}</p>
                    <p class="text-slate-400">{{ number_format($file->size / 1024, 0) }} KB @if($file->width) · {{ $file->width }}×{{ $file->height }} @endif</p>
                    <form method="POST" action="{{ route('staff.media.update', $file->id) }}" class="flex gap-1">@csrf @method('PATCH')
                        <input name="alt_text" value="{{ $file->alt_text }}" placeholder="Teks alternatif" maxlength="200" class="flex-1 min-w-0 rounded-lg border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-2 py-1">
                        <button class="px-2 rounded-lg bg-sky-600 text-white" aria-label="Simpan teks alternatif">✓</button>
                    </form>
                    <div class="flex gap-1 mt-auto">
                        <button type="button" @click="navigator.clipboard.writeText('{{ $file->url }}'); copied = true; setTimeout(() => copied = false, 1500)" class="btn-s btn-s-outline !py-1 !px-2 text-xs font-medium flex-1 justify-center"><span x-show="!copied">Salin URL</span><span x-show="copied" x-cloak>Tersalin ✓</span></button>
                        @if(auth()->user()->hasAnyPermission(['news.delete', 'news.publish']))
                            <form method="POST" action="{{ route('staff.media.destroy', $file->id) }}" onsubmit="return confirm('Hapus gambar ini?')">@csrf @method('DELETE')<button class="btn-s btn-s-danger !py-1 !px-2 text-xs font-medium">Hapus</button></form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-6">{{ $files->links() }}</div>
@endif
@endsection

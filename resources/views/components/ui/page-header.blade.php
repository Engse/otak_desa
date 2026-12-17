{{--
    Kepala halaman standar: breadcrumb + judul + deskripsi + slot "actions" (tombol aksi utama).
    Props: title, description (opsional), breadcrumbs = [['Label', url], ..., ['Halaman ini']]
    Item terakhir tidak perlu URL. Selalu diawali tautan "Beranda" (dashboard staff).
--}}
@props(['title', 'description' => null, 'breadcrumbs' => []])

<div class="mb-6">
    <nav aria-label="Breadcrumb" class="mb-2 text-xs text-slate-500 dark:text-slate-400">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li><a href="{{ route('staff.dashboard') }}" class="hover:text-sky-600 hover:underline">Beranda</a></li>
            @foreach($breadcrumbs as $crumb)
                <li class="flex items-center gap-1.5">
                    <i data-lucide="chevron-right" class="w-3 h-3" aria-hidden="true"></i>
                    @if(! $loop->last && isset($crumb[1]))
                        <a href="{{ $crumb[1] }}" class="hover:text-sky-600 hover:underline">{{ $crumb[0] }}</a>
                    @else
                        <span aria-current="page" class="font-semibold text-slate-700 dark:text-slate-200">{{ $crumb[0] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h2 class="font-display text-2xl font-bold text-slate-800 dark:text-white tracking-tight">{{ $title }}</h2>
            @if($description)
                <p class="text-sm font-normal text-slate-500 dark:text-slate-400 mt-1 max-w-3xl">{{ $description }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
</div>

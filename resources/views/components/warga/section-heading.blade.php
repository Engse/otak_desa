{{-- Judul seksi: label kecil (kicker), judul, subjudul, dan slot aksi opsional di kanan. --}}
@props(['kicker' => null, 'title', 'subtitle' => null, 'dark' => false])

<div class="flex flex-wrap items-end justify-between gap-4 mb-8 reveal">
    <div class="max-w-2xl">
        @if($kicker)<p class="kicker">{{ $kicker }}</p>@endif
        <h2 class="font-display text-2xl font-bold mt-1 {{ $dark ? 'text-white' : 'text-gov-800' }}">{{ $title }}</h2>
        <span class="title-bar mt-3"></span>
        @if($subtitle)<p class="mt-3 text-sm font-normal {{ $dark ? 'text-gov-200' : 'text-slate-500' }}">{{ $subtitle }}</p>@endif
    </div>
    @isset($action)<div>{{ $action }}</div>@endisset
</div>

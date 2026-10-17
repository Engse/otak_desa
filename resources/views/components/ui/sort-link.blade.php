{{-- Tautan judul kolom yang bisa diurutkan (urutan dijalankan di DATABASE lewat ?sort=&dir=). Props: column, label, sort, dir --}}
@props(['column', 'label', 'sort', 'dir' => 'asc'])
@php
    $active = $sort === $column;
    $next = $active && $dir === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $next, 'page' => null]);
@endphp
<a href="{{ $url }}" class="inline-flex items-center gap-1 hover:text-sky-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-sky-500 rounded">
    {{ $label }}
    @if($active)
        <i data-lucide="{{ $dir === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="w-3 h-3" aria-hidden="true"></i>
        <span class="sr-only">(diurutkan {{ $dir === 'asc' ? 'naik' : 'turun' }})</span>
    @else
        <i data-lucide="chevrons-up-down" class="w-3 h-3 opacity-40" aria-hidden="true"></i>
        <span class="sr-only">(klik untuk mengurutkan)</span>
    @endif
</a>

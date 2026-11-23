{{--
    Kartu statistik modern. Props: value, label, icon (Lucide), color (hex 6 digit), href (opsional).
    Bila href diberikan, SELURUH kartu menjadi tautan (satu klik membuka rincian/filter terkait).
    API sama dengan versi lama sehingga seluruh halaman tetap kompatibel.
--}}
@props(['value', 'label', 'icon', 'color' => '#1d6fd6', 'href' => null, 'textClass' => null, 'hint' => null])
@php $cardClass = 'stat-card group block'.($href ? ' focus:outline-none focus-visible:ring-4 focus-visible:ring-sky-400/40' : ''); @endphp

{{-- Bila href ada: <a href="..." aria-label="..." class="stat-card ...">; bila tidak: <div class="stat-card ...">. --}}
@if($href)
<a href="{{ $href }}" aria-label="{{ $label }}: {{ $value }}. Buka rincian." class="{{ $cardClass }}">
@else
<div class="{{ $cardClass }}">
@endif
    <span class="glow" style="background: {{ $color }}"></span>
    <div class="p-5 relative">
        <div class="flex items-start justify-between">
            <span class="stat-icon" style="background: linear-gradient(135deg, {{ $color }}, {{ $color }}bb); box-shadow: 0 12px 24px -12px {{ $color }}">
                <i data-lucide="{{ $icon }}" class="w-5 h-5" aria-hidden="true"></i>
            </span>
            @if($href)
                <span class="text-xs font-semibold text-slate-400 group-hover:text-sky-600 inline-flex items-center gap-1 transition">
                    Detail <i data-lucide="arrow-up-right" class="w-3.5 h-3.5" aria-hidden="true"></i>
                </span>
            @endif
        </div>
        <p class="mt-4 text-3xl font-display font-extrabold text-slate-800 dark:text-white tracking-tight">{{ $value }}</p>
        <p class="text-sm text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ $label }}</p>
        @if($hint)<p class="text-xs text-slate-400 mt-1 truncate">{{ $hint }}</p>@endif
    </div>
@if($href)
</a>
@else
</div>
@endif

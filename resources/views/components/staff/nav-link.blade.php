{{-- Item navigasi tunggal sidebar. Props: href, icon (Lucide, opsional untuk sub-item), active, sub, badge --}}
@props(['href', 'icon' => null, 'active' => false, 'sub' => false, 'badge' => null])

<a href="{{ $href }}"
   class="flex items-center hover-desa-dark rounded-r-xl mr-2 {{ $active ? 'active-desa' : '' }} {{ $sub ? 'pl-12 pr-4 py-2 text-xs' : 'px-4 py-2.5' }}">
    @if($icon)
        <i data-lucide="{{ $icon }}" class="w-[18px] h-[18px] mr-3 flex-shrink-0 {{ $active ? 'text-accent-500' : '' }}"></i>
    @endif
    <span x-show="sidebarOpen" x-cloak class="flex-1 truncate">{{ $slot }}</span>
    @if($badge)
        <span x-show="sidebarOpen" x-cloak class="ml-2 min-w-[1.25rem] h-5 px-1.5 rounded-full bg-sky-200 text-slate-900 text-xs font-semibold tabular-nums flex items-center justify-center">{{ $badge }}</span>
    @endif
</a>

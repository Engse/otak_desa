{{-- Grup menu dengan sub-menu (akordeon). Props: icon, label, active --}}
@props(['icon', 'label', 'active' => false])

<div x-data="{ open: {{ $active ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" :aria-expanded="open"
            class="w-full flex items-center px-4 py-2.5 hover-desa-dark rounded-r-xl mr-2 text-left {{ $active ? 'text-white' : '' }}">
        <i data-lucide="{{ $icon }}" class="w-[18px] h-[18px] mr-3 flex-shrink-0 {{ $active ? 'text-accent-500' : '' }}"></i>
        <span x-show="sidebarOpen" x-cloak class="flex-1 truncate">{{ $label }}</span>
        <i x-show="sidebarOpen" x-cloak data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
    </button>
    <div x-show="open && sidebarOpen" x-cloak x-transition class="ml-6 border-l border-white/10">
        {{ $slot }}
    </div>
</div>

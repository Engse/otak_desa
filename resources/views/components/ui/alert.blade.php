{{--
    Pesan flash (session success/error/warning/info). Contoh:
    @if(session('success'))
        <x-ui.alert type="success" class="mb-4">{{ session('success') }}</x-ui.alert>
    @endif
--}}
@props(['type' => 'success'])

@php
[$style, $icon] = match($type) {
    'error'   => ['bg-red-50 border-red-400 text-red-700 dark:bg-red-900/20 dark:text-red-300', 'alert-circle'],
    'warning' => ['bg-amber-50 border-amber-400 text-amber-700 dark:bg-amber-900/20 dark:text-amber-300', 'alert-triangle'],
    'info'    => ['bg-blue-50 border-blue-400 text-blue-700 dark:bg-blue-900/20 dark:text-blue-300', 'info'],
    default   => ['bg-emerald-50 border-emerald-400 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300', 'check-circle-2'],
};
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-3 border-l-4 rounded p-4 text-sm {$style}"]) }}>
    <i data-lucide="{{ $icon }}" class="w-5 h-5 flex-shrink-0 mt-0.5"></i>
    <div>{{ $slot }}</div>
</div>

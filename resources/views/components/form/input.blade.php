{{-- Input teks generik dengan label, hint, dan pesan error otomatis. --}}
@props(['label' => null, 'name', 'type' => 'text', 'required' => false, 'hint' => null, 'value' => null])

<div>
    @if($label)
        <label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
            {{ $label }} @if($required)<span class="text-red-500">*</span>@endif
        </label>
    @endif
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $name }}"
        value="{{ old($name, $value) }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-4 py-2.5 text-sm placeholder:text-slate-400 focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none transition']) }}
    >
    @if($hint)
        <p class="text-xs text-gray-400 mt-1">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
    @enderror
</div>

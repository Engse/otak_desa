{{-- Dropdown select generik. options: ['value' => 'Label', ...] --}}
@props(['label' => null, 'name', 'options' => [], 'required' => false, 'placeholder' => 'Pilih...', 'selected' => null])

<div>
    @if($label)
        <label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
            {{ $label }} @if($required)<span class="text-red-500">*</span>@endif
        </label>
    @endif
    <select name="{{ $name }}" id="{{ $name }}" @if($required) required @endif
        {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-4 py-2.5 text-sm placeholder:text-slate-400 focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none transition']) }}>
        <option value="" disabled {{ old($name, $selected) ? '' : 'selected' }}>{{ $placeholder }}</option>
        @foreach($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected(old($name, $selected) == $optValue)>{{ $optLabel }}</option>
        @endforeach
    </select>
    @error($name)
        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
    @enderror
</div>

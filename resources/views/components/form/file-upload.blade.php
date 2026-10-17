{{-- Input upload file bergaya dropzone, dengan preview nama file via Alpine.
     Input memakai sr-only (bukan hidden): kontrol display:none + required membuat browser memblokir submit secara diam-diam. --}}
@props(['label' => null, 'name', 'required' => false, 'hint' => 'PDF, JPG, atau PNG. Maks 2MB.', 'multiple' => false])

<div x-data="{ fileName: '', focused: false }">
    @if($label)
        <label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
            {{ $label }} @if($required)<span class="text-red-500">*</span>@endif
        </label>
    @endif
    <label for="{{ $name }}" :class="focused ? 'ring-4 ring-sky-400/30 border-sky-500' : ''" class="flex items-center gap-3 rounded-xl border-2 border-dashed border-sky-200 bg-sky-50/40 dark:bg-white/5 dark:border-white/15 px-4 py-3 text-sm text-slate-500 dark:text-slate-300 hover:border-sky-500 hover:bg-sky-50 cursor-pointer transition">
        <i data-lucide="upload-cloud" class="w-5 h-5 flex-shrink-0"></i>
        <span x-text="fileName || 'Klik untuk pilih file...'" class="truncate"></span>
    </label>
    <input type="file" name="{{ $name }}{{ $multiple ? '[]' : '' }}" id="{{ $name }}"
        x-on:focus="focused = true" x-on:blur="focused = false"
        x-on:change="fileName = $event.target.files.length ? [...$event.target.files].map(f => f.name).join(', ') : ''"
        @if($multiple) multiple @endif @if($required) required @endif class="sr-only peer">
    @if($hint)
        <p class="text-xs text-gray-400 mt-1">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
    @enderror
</div>

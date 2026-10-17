{{--
    Dialog konfirmasi untuk aksi yang mengubah/menghapus data. Tombol pemicu + modal + form (CSRF + method spoofing).
    Props: action (URL), method (POST|PUT|PATCH|DELETE), label (teks tombol pemicu), title, message,
           confirmLabel, icon (Lucide), danger (merah), reason (tampilkan kolom "alasan" -> dikirim sebagai `reason`)
    Slot: isian tambahan di dalam form (opsional).
--}}
@props([
    'action', 'method' => 'POST', 'label', 'title' => 'Konfirmasi', 'message', 'confirmLabel' => 'Ya, lanjutkan',
    'icon' => null, 'danger' => false, 'reason' => false,
])
@php $uid = 'cf'.substr(md5($action.$label), 0, 8); @endphp

<div x-data="{ open: false }" class="inline-block">
    <button type="button" @click="open = true" class="btn-s {{ $danger ? 'btn-s-danger' : 'btn-s-outline' }}">
        @if($icon)<i data-lucide="{{ $icon }}" class="w-4 h-4" aria-hidden="true"></i>@endif
        {{ $label }}
    </button>

    <x-ui.modal show="open" :title="$title" maxWidth="md">
        <form method="POST" action="{{ $action }}" class="space-y-4">
            @csrf
            @if(strtoupper($method) !== 'POST')
                @method($method)
            @endif
            <p class="text-sm text-slate-600 dark:text-slate-300">{{ $message }}</p>
            @if($reason)
                <div>
                    <label for="{{ $uid }}-reason" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Alasan <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" id="{{ $uid }}-reason" name="reason" maxlength="255"
                           class="w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
                </div>
            @endif
            {{ $slot }}
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" @click="open = false" class="btn-s btn-s-outline">Batal</button>
                <button type="submit" class="btn-s {{ $danger ? 'btn-s-danger' : 'btn-s-primary' }}">{{ $confirmLabel }}</button>
            </div>
        </form>
    </x-ui.modal>
</div>

{{--
    Tampilan kosong untuk daftar/tabel tanpa data. Slot "action" opsional
    untuk tombol CTA (mis. "+ Tambah Dokumen").
--}}
@props(['icon' => 'inbox', 'title' => 'Belum ada data', 'description' => null])

<div class="flex flex-col items-center justify-center text-center py-16 px-4">
    <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mb-4">
        <i data-lucide="{{ $icon }}" class="w-7 h-7 text-gray-400"></i>
    </div>
    <h3 class="text-base font-semibold text-gray-700 dark:text-gray-200">{{ $title }}</h3>
    @if($description)
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-sm">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>

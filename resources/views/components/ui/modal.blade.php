{{--
    Modal generik berbasis Alpine.js. Variabel boolean pengontrol
    (x-data) harus sudah didefinisikan di elemen leluhur (ancestor).

    Props: show (nama variabel Alpine, mis. "loginOpen"), title, maxWidth
    Contoh pemakaian, lihat warga/home.blade.php (modal login staff).
--}}
@props(['show' => 'show', 'title' => null, 'maxWidth' => 'md'])

<div x-show="{{ $show }}" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none;">
    <div x-show="{{ $show }}" x-transition.opacity @click="{{ $show }} = false" class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

    <div x-show="{{ $show }}" x-transition
         class="relative bg-white dark:bg-slate-900 rounded-xl shadow-xl ring-1 ring-black/5 w-full max-w-{{ $maxWidth }} max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="font-display font-semibold text-base text-slate-800 dark:text-slate-100">{{ $title }}</h3>
            <button @click="{{ $show }} = false" type="button" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-5">
            {{ $slot }}
        </div>
    </div>
</div>

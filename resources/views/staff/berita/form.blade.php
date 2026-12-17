@extends('layouts.app', ['title' => $news->exists ? 'Edit Berita' : 'Buat Berita', 'hideErrorSummary' => false])

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
@endpush

@section('content')
@php
    $isNew = ! $news->exists;
    $isPublished = $news->status === 'published';
    $config = [
        'id' => $news->id, 'title' => old('title', $news->title), 'slug' => old('slug', $news->slug), 'excerpt' => old('excerpt', $news->excerpt),
        'tags' => old('tags', $tagString), 'seoTitle' => old('seo_title', $news->seo_title), 'metaDescription' => old('meta_description', $news->meta_description),
        'categoryId' => old('category_id', $news->category_id), 'imageAlt' => old('image_alt', $news->image_alt), 'imageCaption' => old('image_caption', $news->image_caption),
        'aiGenerated' => (bool) old('ai_generated', $news->ai_generated), 'content' => old('content', $news->content),
        'imageUrl' => $news->image_url, 'gallery' => $galleryItems,
        'mediaUrl' => route('staff.media.store'), 'aiUrl' => route('staff.berita.ai-draft'), 'csrf' => csrf_token(),
    ];
@endphp

<form method="POST" enctype="multipart/form-data" x-data="newsEditor({{ \Illuminate\Support\Js::from($config) }})" @submit="beforeSubmit()"
      action="{{ $isNew ? route('staff.berita.store') : route('staff.berita.update', $news->id) }}">
    @csrf
    @unless($isNew) @method('PUT') @endunless
    <input type="hidden" name="content" x-ref="content" value="{{ old('content', $news->content) }}">
    <input type="hidden" name="ai_generated" :value="aiGenerated ? 1 : 0">
    <input type="hidden" name="media_id" :value="mediaId">
    <input type="hidden" name="remove_image" :value="removeImage ? 1 : 0">
    <input type="hidden" name="gallery_touched" :value="galleryTouched ? 1 : 0">
    <template x-for="item in gallery" :key="item.id"><input type="hidden" name="gallery_ids[]" :value="item.id"></template>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
            <h2 class="font-display text-2xl font-bold">{{ $isNew ? 'BUAT BERITA' : 'Edit Berita' }}</h2>
            <p class="text-sm text-slate-500">Ketik berita seperti di aplikasi pesan. Tidak perlu paham HTML.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-xs text-slate-400" x-show="savedAt" x-cloak>Draft otomatis tersimpan di perangkat ini · <span x-text="savedAt"></span></span>
            <a href="{{ route('staff.berita.index') }}" class="btn-s btn-s-outline">Kembali</a>
        </div>
    </div>

    <div x-show="restoreOffer" x-cloak class="mb-5 rounded-xl border border-amber-200 bg-amber-50 text-amber-900 p-4 text-sm flex flex-wrap items-center justify-between gap-3">
        <span>Ditemukan draft otomatis yang belum tersimpan di server. Pulihkan?</span>
        <span class="flex gap-2"><button type="button" @click="restore()" class="btn-s btn-s-primary !py-1.5">Pulihkan</button><button type="button" @click="discardRestore()" class="btn-s btn-s-outline !py-1.5">Abaikan</button></span>
    </div>

    <div class="grid xl:grid-cols-12 gap-6">
        {{-- ============ KOLOM UTAMA ============ --}}
        <div class="xl:col-span-8 space-y-5">
            <div class="panel p-5 space-y-5">
                <div>
                    <label for="title" class="block text-sm font-semibold mb-1.5">Judul Berita <span class="text-red-500">*</span></label>
                    <input id="title" name="title" x-model="title" required maxlength="180" placeholder="Contoh: Gotong Royong Warga RT 02 RW 01" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-3 text-lg font-semibold outline-none focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500">
                    <p class="text-xs text-slate-400 mt-1.5">Alamat halaman (slug) otomatis: <code class="bg-slate-100 dark:bg-white/10 px-1.5 py-0.5 rounded" x-text="'/berita/' + (slug || '…')"></code></p>
                </div>

                <div class="ai-panel p-4 flex flex-wrap items-center justify-between gap-3">
                    <div><p class="font-display font-semibold text-base text-slate-800 dark:text-slate-100">Bantuan AI</p><p class="text-xs font-medium text-slate-500">Cukup isi poin kegiatan; AI membuat <strong>draft</strong>. Anda tetap meninjau sebelum menerbitkan.</p></div>
                    <button type="button" @click="aiOpen = true" class="btn-s btn-s-ai"><i data-lucide="sparkles" class="w-4 h-4"></i> Bantu Buat Berita</button>
                </div>

                <div>
                    <p class="block text-sm font-semibold mb-1.5">Isi Berita</p>
                    <div x-ref="editor"></div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mt-2 text-xs text-slate-400">
                        <span>Tips: tempel (Ctrl+V) atau seret foto langsung ke editor.</span>
                        <span><span x-text="plainText ? plainText.split(' ').length : 0"></span> kata · <span x-text="readTime"></span> menit baca (otomatis)</span>
                    </div>
                    @error('content')<p class="text-sm text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="excerpt" class="block text-sm font-semibold mb-1.5">Ringkasan <span class="text-slate-400 font-normal">(kosongkan = otomatis)</span></label>
                    <textarea id="excerpt" name="excerpt" x-model="excerpt" rows="2" maxlength="500" :placeholder="autoExcerpt || 'Ringkasan dibuat otomatis dari isi berita.'" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm outline-none focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500"></textarea>
                </div>
            </div>

            <details class="panel p-5" {{ ($errors->has('seo_title') || $errors->has('meta_description') || $errors->has('slug')) ? 'open' : '' }}>
                <summary class="cursor-pointer font-display font-bold">Pengaturan SEO <span class="text-xs font-normal text-slate-400">(opsional — sudah otomatis)</span></summary>
                <div class="grid sm:grid-cols-2 gap-4 mt-4">
                    <div><label class="block text-sm font-semibold mb-1.5" for="slug">Slug</label><input id="slug" name="slug" x-model="slug" @input="slugTouched = true" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm font-mono"></div>
                    <div><label class="block text-sm font-semibold mb-1.5" for="seo_title">Judul SEO</label><input id="seo_title" name="seo_title" x-model="seoTitle" maxlength="120" :placeholder="autoSeoTitle" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm"></div>
                    <div class="sm:col-span-2"><label class="block text-sm font-semibold mb-1.5" for="meta_description">Deskripsi meta</label><textarea id="meta_description" name="meta_description" x-model="metaDescription" rows="2" maxlength="200" :placeholder="autoExcerpt.slice(0, 155)" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm"></textarea></div>
                </div>
            </details>
        </div>

        {{-- ============ SIDEBAR ============ --}}
        <aside class="xl:col-span-4 space-y-5">
            <div class="panel p-5 xl:sticky xl:top-20 space-y-3">
                <div class="flex items-center justify-between"><p class="font-display font-bold">Penerbitan</p><span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-200">{{ $news->exists ? $news->status_label : 'Baru' }}</span></div>

                <button type="button" @click="openPreview()" class="btn-s btn-s-outline w-full justify-center"><i data-lucide="eye" class="w-4 h-4"></i> Pratinjau</button>

                @if($isPublished)
                    @if($canPublish)
                        <button type="submit" name="action" value="publish" class="btn-s btn-s-success w-full justify-center !py-3"><i data-lucide="check" class="w-4 h-4"></i> Simpan Perubahan</button>
                        <button type="submit" name="action" value="save_draft" class="btn-s btn-s-outline w-full justify-center">Tarik ke Draft</button>
                        <button type="submit" name="action" value="archive" class="btn-s btn-s-outline w-full justify-center" onclick="return confirm('Arsipkan berita ini?')">Arsipkan</button>
                    @else
                        <p class="text-xs text-amber-600">Berita yang sudah terbit hanya dapat diubah oleh pihak yang berwenang menerbitkan.</p>
                    @endif
                @else
                    <button type="submit" name="action" value="save_draft" class="btn-s btn-s-outline w-full justify-center !py-3"><i data-lucide="save" class="w-4 h-4"></i> Simpan Draft</button>
                    @if($canPublish)
                        <button type="submit" name="action" value="publish" class="btn-s btn-s-success w-full justify-center !py-3.5 text-base"><i data-lucide="send" class="w-4 h-4"></i> Terbitkan</button>
                    @else
                        <button type="submit" name="action" value="submit_review" class="btn-s btn-s-primary w-full justify-center !py-3"><i data-lucide="send" class="w-4 h-4"></i> Ajukan untuk Review</button>
                        <p class="text-xs text-slate-400">Penerbitan dilakukan oleh Kepala Desa.</p>
                    @endif
                @endif

                <div class="pt-3 border-t border-slate-100 dark:border-white/10">
                    <label for="published_at" class="block text-sm font-semibold mb-1.5">Tanggal tayang <span class="text-slate-400 font-normal">(kosong = sekarang)</span></label>
                    <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', optional($news->published_at)->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2.5 text-sm">
                    <p class="text-xs font-medium text-slate-400 mt-1">Isi tanggal masa depan untuk menjadwalkan tayang.</p>
                </div>
            </div>

            <div class="panel p-5 space-y-4">
                <div>
                    <label for="category_id" class="block text-sm font-semibold mb-1.5">Kategori <span class="text-red-500">*</span></label>
                    <select id="category_id" name="category_id" x-model="categoryId" required class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2.5 text-sm">
                        <option value="" disabled>Pilih kategori…</option>
                        @foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                    </select>
                </div>
                <div><label for="tags" class="block text-sm font-semibold mb-1.5">Tag <span class="text-slate-400 font-normal">(pisahkan dengan koma)</span></label><input id="tags" name="tags" x-model="tags" placeholder="gotong royong, lingkungan" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2.5 text-sm"></div>
                <div><label for="author_name" class="block text-sm font-semibold mb-1.5">Penulis</label><input id="author_name" name="author_name" value="{{ old('author_name', $news->author_name ?: $defaultAuthor) }}" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2.5 text-sm"></div>
            </div>

            <div class="panel p-5">
                <p class="font-display font-bold mb-3">Foto Utama</p>
                <div class="dropzone p-4 text-center" :class="dragging ? 'is-over' : ''" @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="onPhotoDrop($event)">
                    <template x-if="photoUrl"><img :src="photoUrl" alt="Pratinjau foto utama" class="w-full rounded-xl mb-3 max-h-48 object-cover"></template>
                    <i x-show="!photoUrl" data-lucide="image-plus" class="w-9 h-9 mx-auto text-sky-400"></i>
                    <p class="text-sm font-semibold mt-1" x-text="photoUrl ? 'Ganti foto' : 'Seret foto ke sini'"></p>
                    <p class="text-xs text-slate-400">atau</p>
                    <div class="flex flex-wrap justify-center gap-2 mt-2">
                        <label class="btn-s btn-s-outline !py-1.5 text-xs cursor-pointer">Pilih file<input type="file" name="photo" x-ref="photo" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" @change="onPhotoChosen($event)"></label>
                        <button type="button" @click="openMedia('main')" class="btn-s btn-s-outline !py-1.5 text-xs">Dari Media Library</button>
                        <button type="button" x-show="photoUrl" @click="clearPhoto()" class="btn-s btn-s-danger !py-1.5 text-xs">Hapus</button>
                    </div>
                    <p class="text-xs font-medium text-slate-400 mt-2">JPG/PNG/WEBP/GIF, maks 4 MB. Thumbnail dibuat otomatis.</p>
                </div>
                @error('photo')<p class="text-sm text-red-500 mt-1">{{ $message }}</p>@enderror
                <div class="grid gap-3 mt-3">
                    <div><label for="image_alt" class="block text-xs font-semibold mb-1">Teks alternatif (aksesibilitas)</label><input id="image_alt" name="image_alt" x-model="imageAlt" maxlength="200" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2 text-sm"></div>
                    <div><label for="image_caption" class="block text-xs font-semibold mb-1">Keterangan foto</label><input id="image_caption" name="image_caption" x-model="imageCaption" maxlength="200" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2 text-sm"></div>
                </div>
            </div>

            <div class="panel p-5">
                <div class="flex items-center justify-between mb-3"><p class="font-display font-bold">Galeri Foto</p><button type="button" @click="openMedia('gallery')" class="btn-s btn-s-outline !py-1.5 text-xs">+ Tambah</button></div>
                <div class="grid grid-cols-3 gap-2" x-show="gallery.length">
                    <template x-for="(item, index) in gallery" :key="item.id"><div class="relative aspect-square rounded-lg overflow-hidden"><img :src="item.url" alt="" class="w-full h-full object-cover"><button type="button" @click="removeGallery(index)" class="absolute top-1 right-1 w-6 h-6 rounded-full bg-black/60 text-white text-xs" aria-label="Hapus foto">×</button></div></template>
                </div>
                <p class="text-xs text-slate-400" x-show="!gallery.length">Opsional. Tambahkan beberapa foto kegiatan dari Media Library.</p>
            </div>
        </aside>
    </div>

    {{-- ============ MODAL: BANTUAN AI ============ --}}
    <div x-show="aiOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Buat berita dengan AI">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="aiOpen = false"></div>
        <div class="relative panel w-full max-w-3xl max-h-[92vh] overflow-y-auto scroll-thin">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-white/10 flex items-center justify-between sticky top-0 bg-white dark:bg-[#0d1a2d] z-10">
                <p class="font-display font-semibold text-base">Buat Berita dengan AI</p>
                <button type="button" @click="aiOpen = false" class="w-9 h-9 rounded-full hover:bg-slate-100 dark:hover:bg-white/10" aria-label="Tutup">×</button>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-sm text-slate-500">Isi fakta kegiatan. AI hanya <strong>menata</strong> fakta yang Anda berikan menjadi draft berita formal. Hasilnya tidak akan terbit otomatis.</p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2"><label class="block text-sm font-semibold mb-1.5">Nama kegiatan <span class="text-red-500">*</span></label><input x-model="ai.activity" placeholder="Kegiatan kerja bakti lingkungan RT 02 RW 01" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm"></div>
                    <div><label class="block text-sm font-semibold mb-1.5">Tanggal</label><input x-model="ai.date" type="date" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm"></div>
                    <div><label class="block text-sm font-semibold mb-1.5">Lokasi</label><input x-model="ai.location" placeholder="RT 02 RW 01" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm"></div>
                    <div><label class="block text-sm font-semibold mb-1.5">Peserta</label><input x-model="ai.participants" placeholder="perangkat desa dan warga" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm"></div>
                    <div><label class="block text-sm font-semibold mb-1.5">Penyelenggara</label><input x-model="ai.organizer" placeholder="Pemerintah Desa Penambangan" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm"></div>
                    <div class="sm:col-span-2"><label class="block text-sm font-semibold mb-1.5">Poin penting <span class="text-slate-400 font-normal">(satu poin per baris)</span></label><textarea x-model="ai.key_points" rows="3" placeholder="Membersihkan saluran air&#10;Memilah sampah rumah tangga" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm"></textarea></div>
                    <div class="sm:col-span-2"><label class="block text-sm font-semibold mb-1.5">Keterangan tambahan</label><textarea x-model="ai.notes" rows="2" class="w-full rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2.5 text-sm"></textarea></div>
                </div>
                <p class="text-sm text-red-500" x-show="aiError" x-text="aiError"></p>
                <button type="button" @click="generateAi()" :disabled="aiLoading" class="btn-s btn-s-ai"><i data-lucide="wand-2" class="w-4 h-4"></i> <span x-text="aiLoading ? 'Membuat draft…' : 'Generate Draft'"></span></button>

                <template x-if="aiResult">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 dark:bg-white/5 dark:border-white/10 p-5 space-y-3">
                        <p class="text-xs font-semibold text-sky-700 dark:text-sky-300">DRAFT — <span x-text="aiResult.is_mock ? 'dibuat dengan template (mode mock, tanpa API key)' : 'dibuat oleh ' + aiResult.provider"></span></p>
                        <p class="font-display font-semibold text-base" x-text="aiResult.title"></p>
                        <div class="prose-desa text-sm max-h-56 overflow-y-auto" x-html="aiResult.content"></div>
                        <dl class="text-xs text-slate-500 space-y-1">
                            <div><dt class="inline font-semibold">Ringkasan:</dt> <dd class="inline" x-text="aiResult.summary"></dd></div>
                            <div><dt class="inline font-semibold">Caption foto:</dt> <dd class="inline" x-text="aiResult.caption"></dd></div>
                            <div><dt class="inline font-semibold">Tag:</dt> <dd class="inline" x-text="(aiResult.tags || []).join(', ')"></dd></div>
                            <div><dt class="inline font-semibold">Hashtag:</dt> <dd class="inline" x-text="(aiResult.hashtags || []).join(' ')"></dd></div>
                        </dl>
                        <p class="text-xs text-amber-700 bg-amber-50 rounded-lg p-2" x-text="aiResult.notice"></p>
                        <button type="button" @click="useAiDraft()" class="btn-s btn-s-success"><i data-lucide="check" class="w-4 h-4"></i> Gunakan Draft</button>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- ============ MODAL: MEDIA LIBRARY ============ --}}
    <div x-show="mediaOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Media Library">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="mediaOpen = false"></div>
        <div class="relative panel w-full max-w-4xl max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-white/10 flex flex-wrap items-center justify-between gap-3">
                <p class="font-display font-bold text-lg" x-text="mediaMode === 'main' ? 'Pilih Foto Utama' : (mediaMode === 'gallery' ? 'Tambah ke Galeri' : 'Sisipkan Gambar')"></p>
                <div class="flex items-center gap-2">
                    <input x-model="mediaQuery" @keydown.enter.prevent="loadMedia(true)" placeholder="Cari gambar…" class="rounded-xl border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-3 py-2 text-sm">
                    <label class="btn-s btn-s-primary cursor-pointer">Unggah<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="sr-only" @change="uploadToLibrary($event)"></label>
                    <button type="button" @click="mediaOpen = false" class="w-9 h-9 rounded-full hover:bg-slate-100 dark:hover:bg-white/10" aria-label="Tutup">×</button>
                </div>
            </div>
            <div class="p-5 overflow-y-auto scroll-thin">
                <p class="text-sm text-red-500 mb-3" x-show="mediaError" x-text="mediaError"></p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <template x-for="item in mediaItems" :key="item.id">
                        <button type="button" @click="pickMedia(item)" class="group relative aspect-[4/3] rounded-xl overflow-hidden ring-1 ring-slate-200 dark:ring-white/10 hover:ring-4 hover:ring-sky-400/50 transition">
                            <img :src="item.url" :alt="item.alt || item.name" loading="lazy" class="w-full h-full object-cover">
                            <span class="absolute inset-x-0 bottom-0 p-1.5 text-xs font-medium text-white bg-gradient-to-t from-black/70 to-transparent truncate" x-text="item.name"></span>
                        </button>
                    </template>
                </div>
                <p class="text-center text-sm text-slate-400 py-8" x-show="!mediaLoading && !mediaItems.length">Belum ada gambar. Klik Unggah untuk menambahkan.</p>
                <div class="text-center mt-4"><button type="button" x-show="mediaNext" @click="loadMedia(false)" class="btn-s btn-s-outline">Muat lebih banyak</button></div>
            </div>
        </div>
    </div>

    {{-- ============ MODAL: PRATINJAU ============ --}}
    <div x-show="previewOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Pratinjau berita">
        <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" @click="previewOpen = false"></div>
        <div class="relative bg-white text-slate-800 rounded-xl w-full max-w-3xl max-h-[92vh] overflow-y-auto shadow-xl p-8">
            <button type="button" @click="previewOpen = false" class="absolute top-4 right-4 w-9 h-9 rounded-full hover:bg-slate-100" aria-label="Tutup">×</button>
            <p class="text-xs font-medium tracking-wider text-sky-600 uppercase">Pratinjau tampilan warga</p>
            <h1 class="font-display text-2xl font-bold mt-2" x-text="title || 'Judul berita'"></h1>
            <img x-show="photoUrl" :src="photoUrl" alt="" class="w-full rounded-xl mt-5">
            <div class="prose-desa mt-6" x-html="previewHtml"></div>
        </div>
    </div>
</form>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    <script src="{{ asset('js/news-editor.js') }}"></script>
@endpush

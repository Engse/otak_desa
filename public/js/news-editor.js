/* Editor berita Otak Desa: WYSIWYG (Quill), foto utama drag & drop, paste gambar,
   Media Library, Bantuan AI (draft saja), autosave lokal, pratinjau, dan field otomatis. */
function newsEditor(cfg) {
    'use strict';

    function slugify(text) {
        return (text || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 90);
    }

    return {
        // --- field form ---
        title: cfg.title || '', slug: cfg.slug || '', slugTouched: !!cfg.slug,
        excerpt: cfg.excerpt || '', tags: cfg.tags || '', seoTitle: cfg.seoTitle || '', metaDescription: cfg.metaDescription || '',
        categoryId: cfg.categoryId || '', imageAlt: cfg.imageAlt || '', imageCaption: cfg.imageCaption || '',
        aiGenerated: !!cfg.aiGenerated, plainText: '', readTime: 1,
        quill: null, saving: false,

        // --- foto utama ---
        photoUrl: cfg.imageUrl || '', mediaId: '', dragging: false, removeImage: false,

        // --- galeri ---
        gallery: cfg.gallery || [], galleryTouched: false,

        // --- media library ---
        mediaOpen: false, mediaMode: 'insert', mediaItems: [], mediaLoading: false, mediaQuery: '', mediaError: '', mediaNext: null,

        // --- AI ---
        aiOpen: false, aiLoading: false, aiError: '', aiResult: null,
        ai: { activity: '', date: '', location: '', participants: '', organizer: '', key_points: '', notes: '' },

        // --- pratinjau & autosave ---
        previewOpen: false, previewHtml: '',
        autosaveKey: 'news-draft-' + (cfg.id || 'new'), restoreOffer: null, savedAt: '', _timer: null,

        init() {
            this.$nextTick(() => {
                this.setupQuill();
                this.recompute();
                this.checkRestore();
                this.$watch('title', (value) => { if (!this.slugTouched) { this.slug = slugify(value); } this.queueAutosave(); });
            });
        },

        // ---------- Editor ----------
        setupQuill() {
            const self = this;
            this.quill = new Quill(this.$refs.editor, {
                theme: 'snow',
                placeholder: 'Tulis isi berita di sini. Anda bisa menempel (paste) atau menyeret foto langsung ke editor.',
                modules: {
                    toolbar: {
                        container: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['blockquote', 'link', 'image'], ['clean']],
                        handlers: { image: function () { self.openMedia('insert'); } },
                    },
                },
            });

            if (cfg.content) { this.quill.clipboard.dangerouslyPasteHTML(cfg.content); }

            this.quill.on('text-change', () => { this.syncContent(); this.queueAutosave(); });

            const root = this.quill.root;
            root.addEventListener('paste', (event) => {
                const files = event.clipboardData && event.clipboardData.files;
                if (files && files.length && files[0].type.indexOf('image/') === 0) { event.preventDefault(); this.uploadInline(files[0]); }
            });
            root.addEventListener('drop', (event) => {
                const files = event.dataTransfer && event.dataTransfer.files;
                if (files && files.length && files[0].type.indexOf('image/') === 0) { event.preventDefault(); this.uploadInline(files[0]); }
            });

            this.syncContent();
        },

        currentHtml() {
            if (!this.quill) { return ''; }
            if (this.quill.getText().trim() === '' && this.quill.root.querySelectorAll('img').length === 0) { return ''; }
            return this.quill.root.innerHTML;
        },

        syncContent() {
            this.$refs.content.value = this.currentHtml();
            this.recompute();
        },

        recompute() {
            this.plainText = this.quill ? this.quill.getText().replace(/\s+/g, ' ').trim() : '';
            const words = this.plainText ? this.plainText.split(' ').length : 0;
            this.readTime = Math.max(1, Math.ceil(words / 200));
        },

        get autoExcerpt() { return this.plainText.length > 200 ? this.plainText.slice(0, 200).replace(/\s+\S*$/, '') + '…' : this.plainText; },
        get autoSeoTitle() { return (this.title || 'Judul berita').slice(0, 55) + ' | Desa Penambangan'; },

        // ---------- Upload gambar (editor) ----------
        async uploadInline(file) {
            try {
                const media = await this.uploadFile(file);
                this.insertImage(media.url);
            } catch (e) { alert(e.message || 'Gagal mengunggah gambar.'); }
        },

        insertImage(url) {
            const range = this.quill.getSelection(true) || { index: this.quill.getLength() };
            this.quill.insertEmbed(range.index, 'image', url, 'user');
            this.quill.setSelection(range.index + 1, 0);
        },

        async uploadFile(file) {
            const body = new FormData();
            body.append('file', file);
            body.append('category', 'berita');
            const response = await fetch(cfg.mediaUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' }, body });
            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.files || !data.files.length) {
                const message = (data.errors && data.errors[0]) || data.message || (data.errors && Object.values(data.errors)[0]) || 'Gagal mengunggah gambar (maks 4 MB; JPG/PNG/WEBP/GIF).';
                throw new Error(Array.isArray(message) ? message[0] : message);
            }
            return data.files[0];
        },

        // ---------- Foto utama ----------
        onPhotoChosen(event) { const file = event.target.files[0]; if (file) { this.setPhoto(file); } },
        onPhotoDrop(event) {
            this.dragging = false;
            const file = event.dataTransfer.files[0];
            if (!file || file.type.indexOf('image/') !== 0) { return; }
            const transfer = new DataTransfer(); transfer.items.add(file);
            this.$refs.photo.files = transfer.files;
            this.setPhoto(file);
        },
        setPhoto(file) {
            if (file.size > 4 * 1024 * 1024) { alert('Ukuran foto maksimal 4 MB.'); this.$refs.photo.value = ''; return; }
            this.photoUrl = URL.createObjectURL(file); this.mediaId = ''; this.removeImage = false;
            if (!this.imageAlt) { this.imageAlt = this.title; }
        },
        clearPhoto() { this.photoUrl = ''; this.mediaId = ''; this.$refs.photo.value = ''; this.removeImage = true; },

        // ---------- Media Library ----------
        async openMedia(mode) {
            this.mediaMode = mode; this.mediaOpen = true;
            if (!this.mediaItems.length) { await this.loadMedia(true); }
        },
        async loadMedia(reset) {
            this.mediaLoading = true; this.mediaError = '';
            try {
                const url = new URL(cfg.mediaUrl, window.location.origin);
                url.searchParams.set('json', '1');
                if (this.mediaQuery) { url.searchParams.set('q', this.mediaQuery); }
                if (!reset && this.mediaNext) { url.searchParams.set('page', new URL(this.mediaNext).searchParams.get('page')); }
                const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await response.json();
                this.mediaItems = reset ? data.data : this.mediaItems.concat(data.data);
                this.mediaNext = data.next;
            } catch (e) { this.mediaError = 'Gagal memuat Media Library.'; }
            this.mediaLoading = false;
        },
        async uploadToLibrary(event) {
            const files = Array.from(event.target.files || []);
            for (const file of files) {
                try { const media = await this.uploadFile(file); this.mediaItems.unshift(media); } catch (e) { this.mediaError = e.message; }
            }
            event.target.value = '';
        },
        pickMedia(item) {
            if (this.mediaMode === 'insert') { this.insertImage(item.url); }
            else if (this.mediaMode === 'main') {
                this.mediaId = item.id; this.photoUrl = item.url; this.$refs.photo.value = ''; this.removeImage = false;
                if (!this.imageAlt) { this.imageAlt = item.alt || this.title; }
            } else if (this.mediaMode === 'gallery') {
                if (!this.gallery.find((g) => g.id === item.id) && this.gallery.length < 20) { this.gallery.push({ id: item.id, url: item.url }); this.galleryTouched = true; }
                return; // tetap terbuka agar bisa memilih beberapa
            }
            this.mediaOpen = false;
        },
        removeGallery(index) { this.gallery.splice(index, 1); this.galleryTouched = true; },

        // ---------- Bantuan AI (hanya membuat DRAFT) ----------
        async generateAi() {
            this.aiError = ''; this.aiResult = null;
            if (!this.ai.activity.trim()) { this.aiError = 'Nama kegiatan wajib diisi.'; return; }
            this.aiLoading = true;
            try {
                const response = await fetch(cfg.aiUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf }, body: JSON.stringify(this.ai) });
                const data = await response.json();
                if (!response.ok) { throw new Error((data.errors && Object.values(data.errors)[0][0]) || data.message || 'Gagal membuat draft.'); }
                this.aiResult = data.draft;
            } catch (e) { this.aiError = e.message; }
            this.aiLoading = false;
        },
        useAiDraft() {
            const d = this.aiResult; if (!d) { return; }
            this.title = d.title; if (!this.slugTouched) { this.slug = slugify(d.title); }
            this.excerpt = d.summary; this.seoTitle = d.seo_title; this.metaDescription = d.meta_description;
            this.tags = (d.tags || []).join(', '); this.imageCaption = this.imageCaption || d.caption;
            this.quill.setContents([]); this.quill.clipboard.dangerouslyPasteHTML(d.content);
            this.aiGenerated = true; this.aiOpen = false; this.syncContent(); this.queueAutosave();
        },

        // ---------- Pratinjau ----------
        openPreview() { this.previewHtml = this.currentHtml() || '<p class="text-slate-400">Isi berita masih kosong.</p>'; this.previewOpen = true; },

        // ---------- Autosave lokal ----------
        queueAutosave() {
            clearTimeout(this._timer);
            this._timer = setTimeout(() => {
                try {
                    localStorage.setItem(this.autosaveKey, JSON.stringify({ title: this.title, content: this.currentHtml(), excerpt: this.excerpt, tags: this.tags, savedAt: new Date().toISOString() }));
                    this.savedAt = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                } catch (e) { /* penyimpanan penuh/diblokir */ }
            }, 1500);
        },
        checkRestore() {
            try {
                const raw = localStorage.getItem(this.autosaveKey); if (!raw) { return; }
                const saved = JSON.parse(raw);
                const current = this.currentHtml();
                if (saved && saved.content && saved.content !== current && (saved.title || saved.content)) { this.restoreOffer = saved; }
            } catch (e) { /* abaikan */ }
        },
        restore() {
            const saved = this.restoreOffer; if (!saved) { return; }
            this.title = saved.title || this.title; this.excerpt = saved.excerpt || ''; this.tags = saved.tags || '';
            this.quill.setContents([]); this.quill.clipboard.dangerouslyPasteHTML(saved.content || '');
            this.restoreOffer = null; this.syncContent();
        },
        discardRestore() { try { localStorage.removeItem(this.autosaveKey); } catch (e) { /* abaikan */ } this.restoreOffer = null; },
        beforeSubmit() { this.syncContent(); this.saving = true; try { localStorage.removeItem(this.autosaveKey); } catch (e) { /* abaikan */ } },
    };
}

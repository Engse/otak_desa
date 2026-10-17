{{-- Footer: identitas, tautan penting, kontak & jam pelayanan, media sosial. Data kontak dari config/portal.php. --}}
<footer class="aurora mt-20" aria-label="Footer">
    <div class="blob w-80 h-80 -top-24 left-1/4" style="background: rgba(29,111,214,.45)"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-14 grid grid-cols-1 md:grid-cols-12 gap-10">
        <div class="md:col-span-5">
            <div class="flex items-center gap-3 mb-4">
                <span class="w-12 h-12 rounded-2xl flex items-center justify-center text-white shadow-lg" style="background: linear-gradient(135deg, var(--primary), var(--accent));"><i data-lucide="landmark" class="w-6 h-6"></i></span>
                <div>
                    <p class="font-display font-extrabold tracking-wide">{{ config('portal.name') }}</p>
                    <p class="text-[11px] tracking-[0.16em] uppercase text-gov-300">{{ config('portal.district') }} · {{ config('portal.regency') }} · {{ config('portal.province') }}</p>
                </div>
            </div>
            <p class="text-sm text-gov-200 leading-relaxed max-w-md">
                Portal informasi, layanan publik, dan transparansi desa. Dibangun sebagai "Otak Digital Desa": menyimpan pengetahuan desa, membantu pelayanan warga, dan memantau pembangunan secara terbuka.
            </p>
            <div class="flex gap-2 mt-5">
                @foreach(['facebook' => 'facebook', 'instagram' => 'instagram', 'youtube' => 'youtube'] as $network => $icon)
                    @php $link = config('portal.social.'.$network); @endphp
                    @if($link)
                        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="w-10 h-10 rounded-full glass-dark flex items-center justify-center hover:bg-white/20 transition" aria-label="{{ ucfirst($network) }}"><i data-lucide="{{ $icon }}" class="w-4 h-4"></i></a>
                    @endif
                @endforeach
                <a href="{{ route('public.page', ['section' => 'ppid', 'slug' => 'profil-ppid']) }}" class="px-4 h-10 rounded-full glass-dark inline-flex items-center gap-2 text-xs font-semibold hover:bg-white/20 transition"><i data-lucide="shield-check" class="w-4 h-4"></i> PPID</a>
            </div>
        </div>

        <nav class="md:col-span-3" aria-label="Tautan penting">
            <h4 class="text-sm font-bold tracking-wide mb-4 text-white">Tautan Penting</h4>
            <ul class="space-y-2.5 text-sm text-gov-200">
                <li><a href="{{ route('public.layanan.ajukan') }}" class="hover:text-white transition">Ajukan Surat</a></li>
                <li><a href="{{ route('public.layanan.status') }}" class="hover:text-white transition">Cek Status Permohonan</a></li>
                <li><a href="{{ route('public.pengaduan.create') }}" class="hover:text-white transition">Pengaduan Masyarakat</a></li>
                <li><a href="{{ route('public.knowledge.index') }}" class="hover:text-white transition">Dokumen Desa</a></li>
                <li><a href="{{ route('public.statistik', ['kind' => 'penduduk']) }}" class="hover:text-white transition">Statistik Penduduk</a></li>
                <li><a href="{{ route('public.agenda') }}" class="hover:text-white transition">Agenda Kegiatan</a></li>
                <li><a href="{{ route('public.ai-desa.chat') }}" class="hover:text-white transition">AI Desa</a></li>
            </ul>
        </nav>

        <div class="md:col-span-4">
            <h4 class="text-sm font-bold tracking-wide mb-4 text-white">Kontak &amp; Jam Pelayanan</h4>
            <ul class="space-y-3 text-sm text-gov-200">
                <li class="flex gap-3"><i data-lucide="map-pin" class="w-4 h-4 mt-0.5 flex-shrink-0 text-accent-500"></i><span>{{ config('portal.address') }}</span></li>
                <li class="flex gap-3"><i data-lucide="phone" class="w-4 h-4 mt-0.5 flex-shrink-0 text-accent-500"></i><span>{{ config('portal.phone') }}</span></li>
                <li class="flex gap-3"><i data-lucide="mail" class="w-4 h-4 mt-0.5 flex-shrink-0 text-accent-500"></i><span>{{ config('portal.email') }}</span></li>
                <li class="flex gap-3"><i data-lucide="clock" class="w-4 h-4 mt-0.5 flex-shrink-0 text-accent-500"></i><span>{{ config('portal.service_hours') }}</span></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-3 text-xs text-gov-300">
            <p>&copy; {{ date('Y') }} {{ config('portal.name') }}. Seluruh hak cipta dilindungi.</p>
            <p>Desain terinspirasi struktur informasi <a href="{{ config('portal.reference_site') }}" target="_blank" rel="noopener noreferrer" class="underline hover:text-white">website Kecamatan Balongbendo</a>. Situs ini <strong>bukan</strong> website resmi Kecamatan; data yang tampil adalah data demo.</p>
        </div>
    </div>
</footer>

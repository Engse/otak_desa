@extends('layouts.warga', ['title' => 'Layanan Masyarakat', 'breadcrumbs' => [['Layanan', null]], 'seo' => ['title' => 'Layanan Surat Online', 'description' => 'Daftar layanan surat Desa Penambangan beserta persyaratan dan estimasi waktu penyelesaian.']])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($letterTypes as $i => $type)
            <div class="card p-6 flex flex-col reveal" data-delay="{{ ($i % 3) + 1 }}">
                <div class="flex items-start justify-between">
                    <span class="icon-chip"><i data-lucide="file-text" class="w-5 h-5"></i></span>
                    <span class="chip"><i data-lucide="timer" class="w-3 h-3"></i> {{ $type->processing_days }} hari kerja</span>
                </div>
                <h2 class="font-display text-base font-semibold text-gov-800 mt-4">{{ $type->name }}</h2>
                <p class="text-sm text-slate-500 mt-1">{{ $type->description }}</p>
                <p class="text-xs font-semibold text-gov-700 mt-4">Persyaratan</p>
                <ul class="mt-1 text-sm text-slate-600 space-y-1 flex-1">
                    @foreach((array) $type->requirements as $requirement)
                        <li class="flex gap-2"><i data-lucide="check" class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5"></i>{{ $requirement }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('public.layanan.ajukan', ['jenis' => $type->code]) }}" class="btn btn-primary mt-5">Ajukan <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
            </div>
        @endforeach
    </div>
    <div class="mt-10 card p-6 flex flex-wrap items-center justify-between gap-4">
        <div><p class="font-display font-bold text-gov-800">Sudah mengajukan?</p><p class="text-sm text-slate-500">Cek status dengan nomor permohonan dan nomor HP Anda.</p></div>
        <a href="{{ route('public.layanan.status') }}" class="btn btn-outline"><i data-lucide="search-check" class="w-4 h-4"></i> Cek Status</a>
    </div>
</div>
@endsection

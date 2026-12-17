@extends('layouts.warga', ['title' => 'Pengaduan Saya', 'breadcrumbs' => [['Akun Saya', route('warga.dashboard')]], 'seo' => ['title' => 'Pengaduan Saya', 'robots' => 'noindex,nofollow']])

@section('content')
@php
    $labels = ['open' => 'Diterima', 'in_progress' => 'Diproses', 'resolved' => 'Terselesaikan', 'closed' => 'Ditutup'];
    $colors = ['open' => 'bg-slate-100 text-slate-700', 'in_progress' => 'bg-indigo-100 text-indigo-700', 'resolved' => 'bg-emerald-100 text-emerald-700', 'closed' => 'bg-slate-200 text-slate-600'];
@endphp
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="card p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="kicker">{{ $complaint->complaint_number }} · {{ $categories[$complaint->category] ?? $complaint->category }}</p>
                <h2 class="font-display text-2xl font-bold text-gov-800 mt-1">{{ $complaint->subject }}</h2>
                <p class="text-sm text-slate-500 mt-1">Diterima {{ $complaint->submitted_at->translatedFormat('d F Y, H:i') }}
                    @if($complaint->is_anonymous) · <span class="font-semibold">dikirim sebagai anonim</span> @endif
                </p>
            </div>
            <span class="px-4 py-1.5 rounded-full text-sm font-bold {{ $colors[$complaint->status] ?? '' }}">{{ $labels[$complaint->status] ?? $complaint->status }}</span>
        </div>

        @if($complaint->is_anonymous)
            <p class="mt-4 text-xs text-slate-500 rounded-xl bg-slate-50 p-3">Pengaduan ini anonim: nama, kontak, dan email Anda tidak ditampilkan kepada petugas. Tanggapan tetap dikirim ke email akun Anda dan tampil di halaman ini.</p>
        @endif

        <p class="mt-5 text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $complaint->description }}</p>

        <h3 class="font-display text-base font-semibold text-gov-800 mt-8 mb-4">Tanggapan Petugas</h3>
        @forelse($complaint->responses as $response)
            <div class="rounded-xl bg-gov-50 p-4 mb-3">
                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $response->response }}</p>
                <p class="text-xs text-slate-400 mt-2">Petugas Desa · {{ $response->created_at->translatedFormat('d F Y, H:i') }}</p>
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada tanggapan. Pengaduan Anda sedang menunggu penanganan; tanggapan akan dikirim ke email Anda.</p>
        @endforelse
    </div>
    <p class="text-center text-sm mt-6"><a href="{{ route('warga.dashboard') }}" class="font-semibold text-gov-600 hover:underline">← Kembali ke Akun Saya</a></p>
</div>
@endsection

@extends('layouts.warga', ['title' => 'Cek Status Pengaduan', 'breadcrumbs' => [['Pengaduan Publik', route('public.pengaduan.create')]], 'seo' => ['title' => 'Cek Status Pengaduan', 'description' => 'Pantau tanggapan atas pengaduan Anda dengan nomor dan kode cek.', 'robots' => 'noindex,follow']])

@section('content')
@php
    $labels = ['open' => 'Diterima', 'in_progress' => 'Diproses', 'resolved' => 'Terselesaikan', 'closed' => 'Ditutup'];
    $colors = ['open' => 'bg-slate-100 text-slate-700', 'in_progress' => 'bg-indigo-100 text-indigo-700', 'resolved' => 'bg-emerald-100 text-emerald-700', 'closed' => 'bg-slate-200 text-slate-600'];
@endphp
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <form method="GET" action="{{ route('public.pengaduan.status') }}" class="card p-6 grid sm:grid-cols-5 gap-4 items-end">
        <div class="sm:col-span-2">
            <label for="nomor" class="block text-sm font-semibold text-slate-700 mb-1.5">Nomor Pengaduan</label>
            <input id="nomor" name="nomor" value="{{ request('nomor') }}" placeholder="ADU-{{ now()->year }}-0001" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm uppercase focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
        </div>
        <div class="sm:col-span-2">
            <label for="kode" class="block text-sm font-semibold text-slate-700 mb-1.5">Kode Cek</label>
            <input id="kode" name="kode" value="{{ request('kode') }}" placeholder="6 karakter" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm uppercase tracking-widest focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
        </div>
        <button class="btn btn-primary"><i data-lucide="search" class="w-4 h-4"></i> Cek</button>
    </form>

    @if($complaint)
        <div class="card p-6 sm:p-8 mt-8">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="kicker">{{ $complaint->complaint_number }} · {{ $categories[$complaint->category] ?? $complaint->category }}</p>
                    <h2 class="font-display text-2xl font-bold text-gov-800 mt-1">{{ $complaint->subject }}</h2>
                    <p class="text-sm text-slate-500 mt-1">Diterima {{ $complaint->submitted_at->translatedFormat('d F Y, H:i') }}</p>
                </div>
                <span class="px-4 py-1.5 rounded-full text-sm font-bold {{ $colors[$complaint->status] ?? '' }}">{{ $labels[$complaint->status] ?? $complaint->status }}</span>
            </div>
            <h3 class="font-display text-base font-semibold text-gov-800 mt-8 mb-4">Tanggapan Petugas</h3>
            @forelse($complaint->responses->sortBy('created_at') as $response)
                <div class="rounded-xl bg-gov-50 p-4 mb-3">
                    <p class="text-sm text-slate-700">{{ $response->response }}</p>
                    <p class="text-xs text-slate-400 mt-2">{{ $response->created_at->translatedFormat('d F Y, H:i') }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada tanggapan. Pengaduan Anda sedang menunggu penanganan.</p>
            @endforelse
        </div>
    @elseif($notFound)
        <x-ui.alert type="warning" class="mt-8">Pengaduan tidak ditemukan. Pastikan nomor pengaduan dan kode cek benar.</x-ui.alert>
    @endif
</div>
@endsection

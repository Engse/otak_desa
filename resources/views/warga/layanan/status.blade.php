@extends('layouts.warga', ['title' => 'Cek Status Permohonan', 'breadcrumbs' => [['Layanan', route('public.layanan.index')]], 'seo' => ['title' => 'Cek Status Permohonan Surat', 'description' => 'Pantau status permohonan surat Anda dengan nomor permohonan dan nomor HP.', 'robots' => 'noindex,follow']])

@section('content')
@php
    $labels = ['submitted' => 'Diajukan', 'verified' => 'Diverifikasi', 'processing' => 'Diproses', 'needs_revision' => 'Perlu Perbaikan', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
    $colors = ['submitted' => 'bg-slate-100 text-slate-700', 'verified' => 'bg-sky-100 text-sky-700', 'processing' => 'bg-indigo-100 text-indigo-700', 'needs_revision' => 'bg-amber-100 text-amber-800', 'approved' => 'bg-teal-100 text-teal-700', 'completed' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-rose-100 text-rose-700'];
@endphp
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <form method="GET" action="{{ route('public.layanan.status') }}" class="card p-6 grid sm:grid-cols-5 gap-4 items-end">
        <div class="sm:col-span-2">
            <label for="nomor" class="block text-sm font-semibold text-slate-700 mb-1.5">Nomor Permohonan</label>
            <input id="nomor" name="nomor" value="{{ request('nomor') }}" placeholder="SRT-{{ now()->year }}-0001" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm uppercase focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
        </div>
        <div class="sm:col-span-2">
            <label for="hp" class="block text-sm font-semibold text-slate-700 mb-1.5">Nomor HP Pemohon</label>
            <input id="hp" name="hp" value="{{ request('hp') }}" placeholder="08xxxxxxxxxx" inputmode="tel" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
        </div>
        <button class="btn btn-primary"><i data-lucide="search" class="w-4 h-4"></i> Cek</button>
    </form>
    <p class="text-xs text-slate-400 mt-3">Demi privasi, status hanya tampil bila nomor permohonan dan nomor HP cocok.</p>

    @if($letterRequest)
        <div class="card p-6 sm:p-8 mt-8 reveal in">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="kicker">{{ $letterRequest->request_number }}</p>
                    <h2 class="font-display text-2xl font-extrabold text-gov-800 mt-1">{{ $letterRequest->letterType->name }}</h2>
                    <p class="text-sm text-slate-500 mt-1">Diajukan {{ $letterRequest->submitted_at->translatedFormat('d F Y, H:i') }}</p>
                </div>
                <span class="px-4 py-1.5 rounded-full text-sm font-bold {{ $colors[$letterRequest->status] ?? '' }}">{{ $labels[$letterRequest->status] ?? $letterRequest->status }}</span>
            </div>

            @if($letterRequest->rejection_reason)
                <div class="mt-5 rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-700"><strong>Alasan penolakan:</strong> {{ $letterRequest->rejection_reason }}</div>
            @endif

            <ol class="mt-8 relative border-l-2 border-gov-100 ml-3 space-y-6">
                @foreach($letterRequest->logs->sortBy('created_at') as $log)
                    <li class="ml-6">
                        <span class="absolute -left-[9px] w-4 h-4 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 ring-4 ring-white"></span>
                        <p class="font-semibold text-gov-800 text-sm">{{ $labels[$log->status] ?? $log->status }}</p>
                        <p class="text-xs text-slate-400">{{ $log->created_at->translatedFormat('d F Y, H:i') }}</p>
                        @if($log->note)<p class="text-sm text-slate-600 mt-1">{{ $log->note }}</p>@endif
                    </li>
                @endforeach
            </ol>

            @if($letterRequest->ai_check_result)
                <p class="mt-6 text-xs text-slate-500 rounded-xl bg-slate-50 p-3"><i data-lucide="bot" class="w-3.5 h-3.5 inline"></i> {{ $letterRequest->ai_check_result }}</p>
            @endif

            @if($letterRequest->notifications->isNotEmpty())
                <div class="mt-6">
                    <p class="font-semibold text-gov-800 text-sm mb-2">Notifikasi untuk Anda</p>
                    @foreach($letterRequest->notifications->sortByDesc('sent_at')->take(4) as $notification)
                        <div class="rounded-xl border border-gov-100 p-3 text-sm mb-2"><p class="font-semibold">{{ $notification->title }}</p><p class="text-slate-600">{{ $notification->message }}</p></div>
                    @endforeach
                </div>
            @endif
        </div>
    @elseif($searched)
        <x-ui.alert type="warning" class="mt-8">Permohonan tidak ditemukan. Pastikan nomor permohonan dan nomor HP sama dengan saat mengajukan.</x-ui.alert>
    @endif
</div>
@endsection

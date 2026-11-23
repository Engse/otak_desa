@extends('layouts.warga', ['title' => 'Akun Saya', 'breadcrumbs' => [['Akun Saya', null]], 'seo' => ['title' => 'Akun Saya', 'robots' => 'noindex,nofollow']])

@section('content')
@php
    $complaintLabels = ['open' => 'Diterima', 'in_progress' => 'Diproses', 'resolved' => 'Terselesaikan', 'closed' => 'Ditutup'];
    $letterLabels = ['submitted' => 'Diajukan', 'verified' => 'Diverifikasi', 'processing' => 'Diproses', 'needs_revision' => 'Perlu Perbaikan', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak'];
@endphp
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 space-y-8">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="kicker">Akun Warga</p>
            <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-gov-800 mt-1">Halo, {{ $user->name }}</h2>
            <p class="text-sm text-slate-500 mt-1">{{ $user->email }}
                @if($user->hasVerifiedEmail())
                    <span class="ml-2 inline-flex items-center gap-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold px-2.5 py-0.5"><i data-lucide="badge-check" class="w-3.5 h-3.5"></i> Terverifikasi</span>
                @else
                    <span class="ml-2 inline-flex items-center gap-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-0.5">Belum diverifikasi</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('public.pengaduan.create') }}" class="btn btn-primary"><i data-lucide="megaphone" class="w-4 h-4"></i> Buat Pengaduan</a>
            <a href="{{ route('public.layanan.ajukan') }}" class="btn btn-outline"><i data-lucide="file-plus-2" class="w-4 h-4"></i> Ajukan Surat</a>
            <a href="{{ route('warga.profil') }}" class="btn btn-outline"><i data-lucide="settings" class="w-4 h-4"></i> Profil</a>
        </div>
    </div>

    @unless($user->hasVerifiedEmail())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 flex flex-wrap items-center justify-between gap-4">
            <p class="text-sm text-amber-800 max-w-2xl"><strong>Verifikasi email Anda.</strong> Balasan dan pembaruan dari desa baru dikirim ke email setelah alamat <strong>{{ $user->email }}</strong> terverifikasi. Buka email dari kami dan klik tautannya.</p>
            <form action="{{ route('warga.verification.send') }}" method="POST">@csrf
                <button type="submit" class="btn btn-outline"><i data-lucide="mail" class="w-4 h-4"></i> Kirim ulang email verifikasi</button>
            </form>
        </div>
    @endunless

    <div class="grid lg:grid-cols-2 gap-6">
        <section class="card p-6">
            <h3 class="font-display font-bold text-gov-800 text-lg">Pengaduan Saya</h3>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse($complaints as $complaint)
                    <a href="{{ route('warga.pengaduan.show', $complaint) }}" class="flex items-start justify-between gap-3 py-3 hover:bg-gov-50/60 -mx-2 px-2 rounded-xl">
                        <div class="min-w-0">
                            <p class="text-xs font-mono text-slate-400">{{ $complaint->complaint_number }}@if($complaint->is_anonymous) · anonim @endif</p>
                            <p class="font-semibold text-slate-800 truncate">{{ $complaint->subject }}</p>
                            <p class="text-xs text-slate-400">{{ $complaint->submitted_at->translatedFormat('d M Y') }}</p>
                        </div>
                        <span class="text-xs font-bold rounded-full bg-gov-50 text-gov-700 px-3 py-1 flex-shrink-0">{{ $complaintLabels[$complaint->status] ?? $complaint->status }}</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500 py-2">Belum ada pengaduan. Pengaduan yang Anda kirim saat masuk akan muncul di sini.</p>
                @endforelse
            </div>
        </section>

        <section class="card p-6">
            <h3 class="font-display font-bold text-gov-800 text-lg">Permohonan Surat Saya</h3>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse($letters as $letter)
                    <a href="{{ route('warga.surat.show', $letter) }}" class="flex items-start justify-between gap-3 py-3 hover:bg-gov-50/60 -mx-2 px-2 rounded-xl">
                        <div class="min-w-0">
                            <p class="text-xs font-mono text-slate-400">{{ $letter->request_number }}</p>
                            <p class="font-semibold text-slate-800 truncate">{{ $letter->letterType?->name ?? 'Surat' }}</p>
                            <p class="text-xs text-slate-400">{{ $letter->submitted_at->translatedFormat('d M Y') }}</p>
                        </div>
                        <span class="text-xs font-bold rounded-full bg-gov-50 text-gov-700 px-3 py-1 flex-shrink-0">{{ $letterLabels[$letter->status] ?? $letter->status }}</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500 py-2">Belum ada permohonan. Permohonan yang Anda ajukan saat masuk akan muncul di sini.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="card p-6">
        <h3 class="font-display font-bold text-gov-800 text-lg">Notifikasi Terbaru</h3>
        <div class="mt-4 space-y-2">
            @forelse($notifications as $notification)
                <a href="{{ $notification->data['url'] ?? '#' }}" class="block rounded-xl border border-gov-100 p-3 text-sm hover:border-gov-500 {{ $notification->read_at ? '' : 'bg-gov-50/70' }}">
                    <p class="font-semibold text-slate-800">{{ $notification->data['title'] ?? 'Notifikasi' }}</p>
                    <p class="text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                    <p class="text-xs text-slate-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                </a>
            @empty
                <p class="text-sm text-slate-500">Belum ada notifikasi. Tanggapan desa atas pengaduan Anda akan tampil di sini dan dikirim ke email.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection

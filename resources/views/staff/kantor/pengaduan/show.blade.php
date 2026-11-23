{{--
    Detail & tindak lanjut pengaduan (Modul 4).
    $complaint - model Complaint (with('responses.user','reporter'))
--}}
@extends('layouts.app', ['title' => 'Detail Pengaduan'])

@section('content')
<div class="grid lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-start justify-between flex-wrap gap-3">
                <div>
                    <p class="text-xs font-mono text-gray-400">{{ $complaint->complaint_number }}</p>
                    <h1 class="text-lg font-bold text-gray-800 dark:text-gray-100 mt-1">{{ $complaint->subject }}</h1>
                    @if($complaint->is_anonymous)
                        {{-- Anonim: nama, NIK, kontak, dan email pelapor TIDAK ditampilkan. --}}
                        <p class="text-xs text-gray-400 mt-1 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 font-semibold px-2 py-0.5"><i data-lucide="user-x" class="w-3 h-3"></i> Pelapor anonim</span>
                            <span>Identitas &amp; email disembunyikan &middot; {{ $complaint->submitted_at->diffForHumans() }}</span>
                        </p>
                    @else
                        <p class="text-xs text-gray-400 mt-1">Oleh {{ $complaint->reporter_name }}
                            @if($complaint->reporter_email) &middot; <span title="Email akun warga">{{ $complaint->reporter_email }}</span> @endif
                            &middot; {{ $complaint->submitted_at->diffForHumans() }}</p>
                    @endif
                </div>
                <x-ui.status-badge :status="$complaint->status" />
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-300 mt-4 leading-relaxed">{{ $complaint->description }}</p>
            @if($complaint->location)
                <p class="text-xs text-gray-400 mt-3 flex items-center gap-1"><i data-lucide="map-pin" class="w-3.5 h-3.5"></i> {{ $complaint->location }}</p>
            @endif
            @if($complaint->attachment)
                <a href="{{ route('staff.kantor.pengaduan.attachment', $complaint) }}" target="_blank" class="inline-flex items-center gap-2 text-xs font-semibold text-blue-600 hover:text-blue-800 mt-3">
                    <i data-lucide="paperclip" class="w-3.5 h-3.5"></i> Lihat Lampiran
                </a>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h3 class="font-semibold text-gray-700 dark:text-gray-200 mb-4">Tanggapan</h3>
            <div class="space-y-3 mb-5">
                @forelse($complaint->responses as $response)
                    <div class="bg-gray-50 dark:bg-gray-700/40 rounded-lg p-3.5">
                        <p class="text-sm text-gray-700 dark:text-gray-200">{{ $response->response }}</p>
                        <p class="text-xs text-gray-400 mt-2">{{ $response->user->name ?? '-' }} &middot; {{ $response->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Belum ada tanggapan.</p>
                @endforelse
            </div>
            <form action="{{ route('staff.kantor.pengaduan.respond', $complaint) }}" method="POST" class="space-y-3">
                @csrf
                <x-form.textarea name="response" label="Tulis Tanggapan" :rows="3" required />
                <div class="flex items-center gap-3">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">Kirim Tanggapan</button>
                    <select name="status" class="text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 px-3 py-2">
                        <option value="">Jangan ubah status</option>
                        <option value="in_progress">Tandai: Diproses</option>
                        <option value="resolved">Tandai: Terselesaikan</option>
                        <option value="closed">Tandai: Ditutup</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6 h-fit">
        <h3 class="font-semibold text-gray-700 dark:text-gray-200 mb-4">Disposisikan Tugas Ini</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Teruskan pengaduan ini ke perangkat desa lain untuk ditindaklanjuti.</p>
        <a href="{{ route('staff.kantor.disposisi.create', ['related_type' => 'complaint', 'related_id' => $complaint->id]) }}"
           class="w-full inline-flex items-center justify-center gap-2 border border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 font-medium px-4 py-2.5 rounded-lg transition">
            <i data-lucide="send" class="w-4 h-4"></i> Buat Disposisi
        </a>
    </div>
</div>
@endsection

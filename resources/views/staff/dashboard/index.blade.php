{{--
    Dashboard staf per role (lihat App\Services\DashboardProfile).
    $profile : ['key','title','subtitle','kpis'[label,value,icon,color,href],'quick'[label,icon,href,primary],'tasks' (Disposition)]
    $activeAlerts, $recentAiMessages : koleksi (kosong bila pengguna tidak berizin)
    Seluruh KPI dihitung dari database & menautkan ke daftar yang sudah terfilter.
--}}
@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    @php
        $u = auth()->user();
        // Kelas literal (bukan string dinamis) agar tetap dihasilkan oleh Tailwind JIT.
        $xl = [3 => 'xl:grid-cols-3', 4 => 'xl:grid-cols-4', 5 => 'xl:grid-cols-5', 6 => 'xl:grid-cols-6'][min(max(count($profile['kpis']), 3), 6)];
    @endphp

    <x-ui.page-header :title="$profile['title']" :description="$profile['subtitle']" :breadcrumbs="[['Dashboard']]" />

    @if(count($profile['kpis']))
        <div class="grid grid-cols-2 lg:grid-cols-3 {{ $xl }} gap-4 mb-6">
            @foreach($profile['kpis'] as $kpi)
                <x-ui.stat-card :value="is_numeric($kpi['value']) ? number_format($kpi['value'], 0, ',', '.') : $kpi['value']"
                    :label="$kpi['label']" :icon="$kpi['icon']" :color="$kpi['color']" :href="$kpi['href']" />
            @endforeach
        </div>
    @else
        <x-ui.empty-state icon="layout-dashboard" title="Belum ada ringkasan untuk peran Anda" description="Hubungi Admin Sistem bila Anda memerlukan akses tambahan." />
    @endif

    @if(count($profile['quick']))
        <section class="panel p-5 mb-6" aria-labelledby="quick-title">
            <h3 id="quick-title" class="font-display font-semibold text-base mb-3">Aksi cepat</h3>
            <div class="flex flex-wrap gap-3">
                @foreach($profile['quick'] as $action)
                    <a href="{{ $action['href'] }}" class="btn-s {{ $action['primary'] ? 'btn-s-primary' : 'btn-s-outline' }}">
                        <i data-lucide="{{ $action['icon'] }}" class="w-4 h-4" aria-hidden="true"></i> {{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="grid lg:grid-cols-3 gap-6">
        <section class="panel p-5 lg:col-span-2" aria-labelledby="tasks-title">
            <div class="flex items-center justify-between mb-3">
                <h3 id="tasks-title" class="font-display font-semibold text-base flex items-center gap-2"><i data-lucide="list-checks" class="w-5 h-5 text-sky-600" aria-hidden="true"></i> Tugas saya</h3>
                <a href="{{ route('staff.kantor.disposisi.index') }}" class="text-sm font-semibold text-sky-700 hover:underline">Semua disposisi</a>
            </div>
            @forelse($profile['tasks'] as $task)
                @php $late = $task->due_date && $task->due_date->isPast(); @endphp
                <a href="{{ route('staff.kantor.disposisi.index') }}" class="flex items-start justify-between gap-3 py-3 border-b border-slate-100 dark:border-white/10 last:border-0 hover:bg-slate-50/60 dark:hover:bg-white/5 rounded-lg px-2 -mx-2">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate">{{ $task->subject }}</p>
                        <p class="text-xs text-slate-500">Dari {{ $task->fromUser?->name ?? '—' }}@if($task->due_date) · tenggat {{ $task->due_date->translatedFormat('d M Y') }}@endif</p>
                    </div>
                    <div class="flex flex-col items-end gap-1 flex-shrink-0">
                        <x-ui.status-badge :status="$task->status" />
                        @if($late)<span class="text-xs font-semibold text-red-600">Terlambat</span>@endif
                    </div>
                </a>
            @empty
                <x-ui.empty-state icon="check-circle-2" title="Tidak ada tugas yang menunggu" description="Disposisi yang ditugaskan kepada Anda akan tampil di sini." />
            @endforelse
        </section>

        <div class="space-y-6">
            @if($u->hasPermission('document.view'))
                <section class="panel p-5" aria-labelledby="alerts-title">
                    <h3 id="alerts-title" class="font-display font-semibold text-base flex items-center gap-2 mb-3"><i data-lucide="alert-triangle" class="w-5 h-5 text-amber-500" aria-hidden="true"></i> Peringatan dokumen</h3>
                    @forelse($activeAlerts as $alert)
                        <div class="py-2.5 border-b border-slate-100 dark:border-white/10 last:border-0">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-medium">{{ $alert->title }}</p>
                                <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $alert->severity === 'critical' ? 'bg-red-500' : ($alert->severity === 'warning' ? 'bg-amber-500' : 'bg-blue-500') }}" title="{{ $alert->severity }}"></span>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $alert->message }}</p>
                        </div>
                    @empty
                        <x-ui.empty-state icon="shield-check" title="Tidak ada peringatan" description="Dokumen dan program dalam kondisi baik." />
                    @endforelse
                </section>
            @endif

            @if($u->hasPermission('ai.use'))
                <section class="panel p-5" aria-labelledby="ai-title">
                    <div class="flex items-center justify-between mb-3">
                        <h3 id="ai-title" class="font-display font-semibold text-base flex items-center gap-2"><i data-lucide="activity" class="w-5 h-5 text-sky-600" aria-hidden="true"></i> Aktivitas AI Desa</h3>
                        <a href="{{ route('staff.ai-desa.index') }}" class="text-sm font-semibold text-sky-700 hover:underline">Buka</a>
                    </div>
                    @forelse($recentAiMessages as $message)
                        <div class="py-2.5 border-b border-slate-100 dark:border-white/10 last:border-0">
                            <p class="text-sm line-clamp-2">{{ $message->message }}</p>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $message->created_at->diffForHumans() }}</p>
                        </div>
                    @empty
                        <x-ui.empty-state icon="bot" title="Belum ada aktivitas AI" />
                    @endforelse
                </section>
            @endif
        </div>
    </div>
@endsection

<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\Document;
use App\Models\Family;
use App\Models\IncomingLetter;
use App\Models\LetterRequest;
use App\Models\News;
use App\Models\OutgoingLetter;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageEvent;
use App\Models\VillageProgram;
use App\Support\Like;
use Illuminate\Support\Collection;

/**
 * Pencarian global topbar staf. Setiap kelompok hasil hanya dicari bila pengguna memegang izin modulnya,
 * sehingga pencarian TIDAK PERNAH menjadi jalan pintas untuk data yang tidak boleh dilihat.
 * Penduduk ditampilkan dengan ID demo (bukan NIK); dokumen memakai Document::visibleToRole (sama dengan RAG).
 */
class StaffSearchService
{
    public const MIN_LENGTH = 2;

    public const PER_GROUP = 5;

    /**
     * @return array<int, array{key: string, label: string, icon: string, items: array<int, array{title: string, subtitle: string, url: string}>}>
     */
    public function search(User $user, string $term): array
    {
        $term = trim($term);
        if (mb_strlen($term) < self::MIN_LENGTH || ! $user->isStaff()) {
            return [];
        }

        $like = Like::contains($term);
        $esc = Like::ESCAPE;
        $groups = [];

        if ($user->hasPermission('resident.view')) {
            $groups[] = $this->group('penduduk', 'Penduduk', 'users',
                Resident::active()
                    ->where(fn ($w) => $w->whereRaw("LOWER(name) LIKE ? {$esc}", [$like])->orWhereRaw("LOWER(demo_id) LIKE ? {$esc}", [$like]))
                    ->orderBy('name')->limit(self::PER_GROUP)->get()
                    ->map(fn (Resident $r) => [
                        'title' => $r->name,
                        'subtitle' => $r->demo_id.' · '.($r->dusun ?? '—').' RW '.$r->rw.'/RT '.$r->rt,
                        'url' => route('staff.database.penduduk.show', $r),
                    ]));

            $groups[] = $this->group('keluarga', 'Keluarga', 'home',
                Family::query()
                    ->where(fn ($w) => $w->whereRaw("LOWER(head_name) LIKE ? {$esc}", [$like])->orWhereRaw("LOWER(demo_id) LIKE ? {$esc}", [$like]))
                    ->orderBy('head_name')->limit(self::PER_GROUP)->get()
                    ->map(fn (Family $f) => [
                        'title' => $f->head_name,
                        'subtitle' => $f->demo_id.' · RW '.$f->rw.'/RT '.$f->rt,
                        'url' => route('staff.database.keluarga.show', $f),
                    ]));
        }

        if ($user->hasPermission('document.view')) {
            $groups[] = $this->group('dokumen', 'Dokumen', 'folder-open',
                Document::visibleToRole($user->role)
                    ->whereRaw("LOWER(title) LIKE ? {$esc}", [$like])
                    ->latest('id')->limit(self::PER_GROUP)->get()
                    ->map(fn (Document $d) => [
                        'title' => $d->title,
                        'subtitle' => ($d->period ?? '—').' · '.$d->access_level,
                        'url' => route('staff.knowledge.show', $d->id),
                    ]));
        }

        if ($user->hasPermission('service.manage')) {
            $groups[] = $this->group('layanan', 'Permohonan layanan', 'file-text',
                LetterRequest::query()
                    ->where(fn ($w) => $w->whereRaw("LOWER(request_number) LIKE ? {$esc}", [$like])->orWhereRaw("LOWER(applicant_name) LIKE ? {$esc}", [$like]))
                    ->latest('submitted_at')->limit(self::PER_GROUP)->get()
                    ->map(fn (LetterRequest $l) => [
                        'title' => $l->request_number,
                        'subtitle' => $l->applicant_name.' · '.$l->status,
                        'url' => route('staff.pelayanan.show', $l),
                    ]));
        }

        if ($user->hasPermission('complaint.manage')) {
            $groups[] = $this->group('pengaduan', 'Pengaduan', 'megaphone',
                Complaint::query()
                    ->where(fn ($w) => $w->whereRaw("LOWER(complaint_number) LIKE ? {$esc}", [$like])->orWhereRaw("LOWER(subject) LIKE ? {$esc}", [$like]))
                    ->latest('submitted_at')->limit(self::PER_GROUP)->get()
                    ->map(fn (Complaint $c) => [
                        'title' => $c->subject,
                        'subtitle' => $c->complaint_number.' · '.$c->status,
                        'url' => route('staff.kantor.pengaduan.show', $c),
                    ]));
        }

        if ($user->hasAnyPermission(['monitoring.manage', 'reports.view'])) {
            $groups[] = $this->group('program', 'Program pembangunan', 'hard-hat',
                VillageProgram::query()
                    ->whereRaw("LOWER(name) LIKE ? {$esc}", [$like])
                    ->orderBy('name')->limit(self::PER_GROUP)->get()
                    ->map(fn (VillageProgram $p) => [
                        'title' => $p->name,
                        'subtitle' => $p->status,
                        'url' => route('staff.monitoring.pembangunan'),
                    ]));
        }

        if ($user->hasAnyPermission(['news.create', 'news.edit', 'news.publish', 'news.review'])) {
            $groups[] = $this->group('berita', 'Berita', 'newspaper',
                News::query()
                    ->whereRaw("LOWER(title) LIKE ? {$esc}", [$like])
                    ->latest('updated_at')->limit(self::PER_GROUP)->get()
                    ->map(fn (News $n) => [
                        'title' => $n->title,
                        'subtitle' => News::STATUSES[$n->status] ?? $n->status,
                        'url' => route('staff.berita.edit', $n->id),
                    ]));
        }

        if ($user->hasPermission('mail.view')) {
            $groups[] = $this->group('surat-masuk', 'Surat masuk', 'inbox',
                IncomingLetter::query()
                    ->where(fn ($w) => $w
                        ->whereRaw("LOWER(agenda_number) LIKE ? {$esc}", [$like])
                        ->orWhereRaw("LOWER(letter_number) LIKE ? {$esc}", [$like])
                        ->orWhereRaw("LOWER(sender) LIKE ? {$esc}", [$like])
                        ->orWhereRaw("LOWER(subject) LIKE ? {$esc}", [$like]))
                    ->latest('received_date')->limit(self::PER_GROUP)->get()
                    ->map(fn (IncomingLetter $l) => [
                        'title' => $l->subject,
                        'subtitle' => $l->agenda_number.' · '.$l->sender.' · '.$l->status_label,
                        'url' => route('staff.sekretariat.masuk.show', $l),
                    ]));

            $groups[] = $this->group('surat-keluar', 'Surat keluar', 'send',
                OutgoingLetter::query()
                    ->where(fn ($w) => $w
                        ->whereRaw("LOWER(COALESCE(letter_number, '')) LIKE ? {$esc}", [$like])
                        ->orWhereRaw("LOWER(destination) LIKE ? {$esc}", [$like])
                        ->orWhereRaw("LOWER(subject) LIKE ? {$esc}", [$like]))
                    ->latest('letter_date')->limit(self::PER_GROUP)->get()
                    ->map(fn (OutgoingLetter $l) => [
                        'title' => $l->subject,
                        'subtitle' => ($l->letter_number ?? 'Belum bernomor').' · '.$l->destination.' · '.(OutgoingLetter::APPROVAL[$l->approval_status] ?? $l->approval_status),
                        'url' => route('staff.sekretariat.keluar.show', $l),
                    ]));
        }

        // Agenda: bagian dari kalender kantor yang dapat dibuka setiap staf (dashboard.view).
        $groups[] = $this->group('agenda', 'Agenda', 'calendar-days',
            VillageEvent::query()
                ->whereRaw("LOWER(title) LIKE ? {$esc}", [$like])
                ->orderByDesc('start_at')->limit(self::PER_GROUP)->get()
                ->map(fn (VillageEvent $e) => [
                    'title' => $e->title,
                    'subtitle' => $e->start_at?->translatedFormat('d M Y H:i') ?? '—',
                    // Ke bulan kegiatan itu (tempat tombol Ubah/Hapus), bukan ke bulan berjalan.
                    'url' => route('staff.kantor.kalender.index', ['month' => $e->start_at->month, 'year' => $e->start_at->year]),
                ]));

        return array_values(array_filter($groups, fn (array $g) => $g['items'] !== []));
    }

    /** @param  Collection<int, array{title: string, subtitle: string, url: string}>  $items */
    private function group(string $key, string $label, string $icon, Collection $items): array
    {
        return ['key' => $key, 'label' => $label, 'icon' => $icon, 'items' => $items->values()->all()];
    }
}

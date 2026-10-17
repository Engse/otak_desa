<?php

namespace App\Http\Controllers\Staff\Kantor;

use App\Http\Controllers\Controller;
use App\Models\VillageEvent;
use App\Services\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Kalender Kegiatan Desa: lihat, tambah, UBAH (termasuk menjadwal ulang) dan HAPUS.
 *
 * Seluruh staf dan Kepala Desa (izin dashboard.view, sama seperti menambah) dapat mengubah/menghapus
 * agar jadwal bisa disesuaikan saat ada perubahan. Pengamannya: dialog konfirmasi sebelum menghapus,
 * kolom updated_by ("terakhir diubah oleh"), dan audit log berisi nilai lama -> baru (untuk hapus: salinan data).
 * Kegiatan dibaca langsung dari database oleh portal warga, dashboard, dan pencarian, sehingga perubahan
 * langsung berlaku di semua tempat itu.
 */
class KalenderController extends Controller
{
    public function index(Request $request)
    {
        // Batasi bulan/tahun: ?month=13&year=99999 sebelumnya bisa menjatuhkan halaman.
        $month = min(12, max(1, (int) $request->query('month', now()->month)));
        $year = min(2100, max(2000, (int) $request->query('year', now()->year)));
        $current = Carbon::createFromDate($year, $month, 1);

        $events = VillageEvent::with('creator:id,name', 'updater:id,name')
            ->whereYear('start_at', $year)->whereMonth('start_at', $month)
            ->orderBy('start_at')->get();

        $prev = $current->copy()->subMonth();
        $next = $current->copy()->addMonth();

        return view('staff.kantor.kalender.index', [
            'events' => $events,
            'monthLabel' => $current->translatedFormat('F Y'),
            'month' => $month, 'year' => $year,
            'prevMonth' => $prev->month, 'prevYear' => $prev->year,
            'nextMonth' => $next->month, 'nextYear' => $next->year,
            'isCurrentMonth' => $current->isSameMonth(now()),
        ]);
    }

    public function create()
    {
        return view('staff.kantor.kalender.form', ['event' => new VillageEvent(['is_public' => false]), 'categories' => $this->categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules(), $this->messages(), $this->attributes());

        $event = VillageEvent::create(array_merge($validated, [
            'slug' => Str::slug($validated['title']).'-'.Str::random(6),
            'is_public' => $request->boolean('is_public'),
            'created_by' => $request->user()->id,
        ]));

        AuditLogger::log('create', 'kalender', $event, 'Menambah kegiatan "'.$event->title.'"', ['start_at' => $this->display($event->start_at), 'is_public' => $event->is_public]);

        return $this->backToMonth($event->start_at)->with('success', 'Kegiatan "'.$event->title.'" ditambahkan ke kalender.');
    }

    public function edit(VillageEvent $event)
    {
        return view('staff.kantor.kalender.form', ['event' => $event, 'categories' => $this->categories()]);
    }

    /**
     * Ubah kegiatan. `slug` dan `created_by` tidak pernah berubah (tidak ada URL berbasis slug; pembuat awal tetap tercatat);
     * `updated_by` diisi pengguna yang mengubah. Tanpa perubahan nyata tidak ada yang disimpan/dicatat.
     */
    public function update(Request $request, VillageEvent $event): RedirectResponse
    {
        $validated = $request->validate($this->rules(), $this->messages(), $this->attributes());

        $oldStart = $event->start_at;
        $event->fill(array_merge($validated, ['is_public' => $request->boolean('is_public')]));

        $changedKeys = array_values(array_diff(array_keys($event->getDirty()), ['updated_by', 'updated_at']));
        if (! $changedKeys) {
            return $this->backToMonth($event->start_at)->with('info', 'Tidak ada perubahan pada kegiatan "'.$event->title.'".');
        }

        $changes = [];
        foreach ($changedKeys as $key) {
            $changes[$key] = ['dari' => $this->display($event->getOriginal($key)), 'menjadi' => $this->display($event->getAttribute($key))];
        }

        $event->updated_by = $request->user()->id;
        $event->save();

        $rescheduled = in_array('start_at', $changedKeys, true) || in_array('end_at', $changedKeys, true);
        AuditLogger::log('update', 'kalender', $event, ($rescheduled ? 'Menjadwal ulang' : 'Mengubah').' kegiatan "'.$event->title.'"', ['changes' => $changes]);

        $message = in_array('start_at', $changedKeys, true)
            ? 'Jadwal "'.$event->title.'" dipindahkan dari '.$this->display($oldStart).' ke '.$this->display($event->start_at).'.'
            : 'Kegiatan "'.$event->title.'" diperbarui.';

        return $this->backToMonth($event->start_at)->with('success', $message);
    }

    public function destroy(VillageEvent $event): RedirectResponse
    {
        $snapshot = [
            'title' => $event->title, 'start_at' => $this->display($event->start_at), 'end_at' => $this->display($event->end_at),
            'location' => $event->location, 'category' => $event->category, 'is_public' => $event->is_public,
        ];
        $when = $event->start_at;
        $title = $event->title;

        $event->delete();

        AuditLogger::log('delete', 'kalender', $event, 'Menghapus kegiatan "'.$title.'"', ['snapshot' => $snapshot]);

        return $this->backToMonth($when)->with('success', 'Kegiatan "'.$title.'" dihapus dari kalender.');
    }

    // ------------------------------------------------------------------ util

    /** @return array<string, array<int, string>> */
    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'start_at' => ['required', 'date', 'after:2000-01-01', 'before:2101-01-01'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at', 'before:2101-01-01'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'end_at.after_or_equal' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
            'start_at.after' => 'Waktu mulai tidak valid.',
            'start_at.before' => 'Waktu mulai tidak valid.',
        ];
    }

    /** @return array<string, string> */
    private function attributes(): array
    {
        return ['title' => 'judul kegiatan', 'description' => 'deskripsi', 'location' => 'lokasi', 'category' => 'kategori', 'start_at' => 'waktu mulai', 'end_at' => 'waktu selesai'];
    }

    /** Saran kategori: bawaan + yang sudah dipakai di database (tanpa beda huruf besar/kecil). */
    private function categories()
    {
        return collect(VillageEvent::CATEGORY_SUGGESTIONS)
            ->merge(VillageEvent::query()->whereNotNull('category')->distinct()->pluck('category'))
            ->map(fn ($c) => trim((string) $c))->filter()
            ->unique(fn ($c) => mb_strtolower($c))->sort()->values();
    }

    private function backToMonth(?CarbonInterface $date): RedirectResponse
    {
        $date ??= now();

        return redirect()->route('staff.kantor.kalender.index', ['month' => $date->month, 'year' => $date->year]);
    }

    /** Nilai ringkas yang mudah dibaca untuk pesan & audit log. */
    private function display(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof CarbonInterface) {
            return $value->format('d M Y H:i');
        }
        if (is_bool($value)) {
            return $value ? 'Publik' : 'Internal';
        }

        return Str::limit((string) $value, 160);
    }
}

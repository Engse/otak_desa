<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\Disposition;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\ServiceCounter;
use App\Models\ServiceNotification;
use App\Models\ServiceQueue;
use App\Models\TaskNotification;
use App\Models\User;
use App\Notifications\GeneralNotice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * 22 permohonan surat, 17 pengaduan, antrean hari ini, disposisi, tugas, dan
 * notifikasi - semua dummy. Beberapa permohonan sengaja melewati SLA dan satu
 * kategori pengaduan (infrastruktur) meningkat bulan ini agar "AI Insight"
 * Kades punya bahan nyata dari data terstruktur.
 */
class ServiceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (LetterRequest::exists()) {
            return;
        }

        mt_srand(77);
        $staff = User::where('email', 'staff@penambangan.test')->first();
        $kades = User::where('email', 'kades@penambangan.test')->first();
        $pembangunan = User::where('email', 'pembangunan@penambangan.test')->first();

        $this->letters($staff);
        $this->complaints($staff);
        $this->queue();
        $this->dispositions($kades, $staff, $pembangunan);
        $this->notifications($kades, $staff);
    }

    private function letters(User $staff): void
    {
        $types = LetterType::pluck('id', 'code');
        $residents = Resident::orderBy('id')->limit(30)->get();

        // [kode, status, hari lalu diajukan]
        $plan = [
            ['SKD', 'completed', 68], ['SKU', 'completed', 61], ['SKTM', 'completed', 58], ['N1', 'completed', 52],
            ['SKD', 'completed', 47], ['SKCK', 'completed', 41], ['SKL', 'completed', 36], ['SKD', 'completed', 30],
            ['SKU', 'completed', 24], ['SKTM', 'rejected', 22], ['SKD', 'approved', 9], ['SKCK', 'needs_revision', 8],
            ['SKU', 'processing', 7], ['SKD', 'processing', 6], ['N1', 'verified', 5], ['SKM', 'needs_revision', 4],
            ['SKTM', 'submitted', 3], ['SKD', 'submitted', 2], ['SKU', 'verified', 2], ['SKCK', 'submitted', 1],
            ['SKL', 'submitted', 1], ['SKD', 'processing', 0],
        ];

        $flow = ['submitted', 'verified', 'processing', 'approved', 'completed'];

        foreach ($plan as $i => [$code, $status, $daysAgo]) {
            $resident = $residents[$i % $residents->count()];
            $type = LetterType::where('code', $code)->first();
            $submitted = now()->subDays($daysAgo)->setTime(8 + ($i % 6), 10 + $i);
            $number = sprintf('SRT-%d-%04d', now()->year, $i + 1);

            $request = LetterRequest::create([
                'request_number' => $number,
                'letter_type_id' => $types[$code],
                'nik' => $resident->nik,
                'applicant_name' => $resident->name,
                'phone_number' => '08123456'.sprintf('%04d', $i + 1),
                'address' => "{$resident->dusun}, RT {$resident->rt} RW {$resident->rw}",
                'purpose' => 'Keperluan administrasi (data demo)',
                'status' => $status,
                'rejection_reason' => $status === 'rejected' ? 'Data pemohon tidak sesuai dengan dokumen pendukung (contoh).' : null,
                'ai_check_result' => 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.',
                'processed_by' => $status === 'submitted' ? null : $staff->id,
                'processed_at' => $status === 'submitted' ? null : $submitted->copy()->addHours(3),
                'completed_at' => $status === 'completed' ? $submitted->copy()->addDays(max(1, $type->processing_days - ($i % 2))) : null,
                'submitted_at' => $submitted,
            ]);

            // Riwayat status
            $path = match ($status) {
                'rejected' => ['submitted', 'verified', 'rejected'],
                'needs_revision' => ['submitted', 'verified', 'needs_revision'],
                default => array_slice($flow, 0, array_search($status, $flow, true) + 1),
            };
            foreach ($path as $step => $logStatus) {
                $request->logs()->create([
                    'status' => $logStatus,
                    'note' => $logStatus === 'submitted' ? 'Permohonan diterima sistem.' : ($logStatus === 'needs_revision' ? 'Foto KK kurang jelas, mohon diperjelas.' : 'Status diperbarui oleh petugas.'),
                    'changed_by' => $logStatus === 'submitted' ? null : $staff->id,
                    'created_at' => $submitted->copy()->addHours($step * 5),
                ]);
            }

            // Lampiran dummy (teks) pada permohonan awal, disimpan privat
            if ($i < 8) {
                foreach (['KTP', 'KK'] as $label) {
                    $file = "letter_attachments/seed/{$number}-".strtolower($label).'.txt';
                    Storage::disk('local')->put($file, "BERKAS {$label} DUMMY untuk {$number}. Bukan dokumen kependudukan asli.");
                    $request->attachments()->create(['document_name' => $label, 'file_path' => $file, 'file_type' => 'txt', 'uploaded_at' => $submitted]);
                }
            }

            if (in_array($status, ['completed', 'needs_revision', 'rejected'], true)) {
                ServiceNotification::create([
                    'letter_request_id' => $request->id,
                    'recipient_contact' => $request->phone_number,
                    'title' => 'Update Permohonan '.$number,
                    'message' => match ($status) {
                        'completed' => 'Surat Anda sudah selesai dan siap diambil di kantor desa.',
                        'needs_revision' => 'Permohonan perlu diperbaiki: Foto KK kurang jelas, mohon diperjelas.',
                        default => 'Permohonan surat ditolak. Silakan hubungi petugas.',
                    },
                    'channel' => 'app',
                    'sent_at' => $submitted->copy()->addDays(1),
                ]);
            }
        }
    }

    private function complaints(User $staff): void
    {
        $at = function (int $monthsAgo, int $day) {
            $moment = now()->startOfMonth()->subMonths($monthsAgo)->addDays($day)->setTime(8 + $day % 8, 15);

            return $moment->isFuture() ? now()->subHours(2 + $day) : $moment;
        };

        // [bulan lalu, hari, kategori, judul, lokasi, status, prioritas, anonim]
        $plan = [
            [0, 2, 'infrastruktur', 'Jalan berlubang di RT 01 RW 03', 'RT 01 RW 03', 'in_progress', 'medium', false],
            [0, 5, 'infrastruktur', 'Lampu jalan padam di gang menuju balai dusun', 'Dusun B', 'open', 'medium', false],
            [0, 9, 'infrastruktur', 'Saluran air tersumbat saat hujan', 'RT 04 RW 02', 'open', 'high', false],
            [0, 12, 'infrastruktur', 'Genangan air di depan balai dusun', 'Dusun A', 'open', 'medium', false],
            [0, 14, 'lingkungan', 'Sampah menumpuk di TPS lingkungan', 'RT 02 RW 01', 'in_progress', 'medium', false],
            [0, 15, 'whistleblowing', 'Dugaan pungutan di luar ketentuan pada pelayanan', '-', 'in_progress', 'high', true],
            [1, 3, 'infrastruktur', 'Jalan rusak setelah hujan deras', 'RT 03 RW 01', 'resolved', 'medium', false],
            [1, 8, 'pelayanan', 'Antrean pelayanan terlalu lama', 'Kantor Desa', 'resolved', 'low', false],
            [1, 12, 'sosial', 'Usulan pendataan penerima bantuan', 'Dusun C', 'closed', 'medium', false],
            [1, 17, 'keamanan', 'Kendaraan parkir sembarangan di jalan sempit', 'RT 01 RW 02', 'resolved', 'low', false],
            [1, 21, 'lingkungan', 'Bau limbah dari usaha rumahan', 'RT 04 RW 03', 'resolved', 'medium', false],
            [2, 5, 'pelayanan', 'Informasi persyaratan surat kurang jelas', 'Portal', 'closed', 'low', false],
            [2, 13, 'sosial', 'Permohonan bantuan sembako warga lansia', 'Dusun B', 'resolved', 'medium', false],
            [2, 22, 'lingkungan', 'Selokan dangkal dan berbau', 'RT 02 RW 02', 'closed', 'low', false],
            [3, 6, 'infrastruktur', 'Permintaan perbaikan jembatan kecil', 'Dusun C', 'resolved', 'medium', false],
            [3, 19, 'pelayanan', 'Keterlambatan penerbitan surat keterangan', 'Kantor Desa', 'closed', 'low', false],
            [0, 10, 'permohonan_informasi', 'Permohonan salinan APBDes 2026', '-', 'resolved', 'low', false],
        ];

        foreach ($plan as $i => [$monthsAgo, $day, $category, $subject, $location, $status, $priority, $anonymous]) {
            $submitted = $at($monthsAgo, $day);

            $complaint = Complaint::create([
                'complaint_number' => sprintf('ADU-%d-%04d', now()->year, $i + 1),
                'tracking_code' => $i === 0 ? 'DEMO01' : strtoupper(substr(md5('cmp'.$i), 0, 6)),
                'is_anonymous' => (bool) $anonymous,
                'reporter_name' => $anonymous ? 'Anonim' : ['Budi Santoso', 'Siti Aminah', 'Andi Pratama', 'Dewi Lestari'][$i % 4],
                'reporter_contact' => $anonymous ? null : '08129990'.sprintf('%03d', $i),
                'category' => $category,
                'subject' => $subject,
                'description' => 'Laporan contoh (data demo): '.$subject.'. Mohon ditindaklanjuti oleh pihak berwenang.',
                'location' => $location,
                'status' => $status,
                'priority' => $priority,
                'submitted_at' => $submitted,
                'resolved_at' => in_array($status, ['resolved', 'closed'], true) ? $submitted->copy()->addDays(4) : null,
            ]);

            if ($status !== 'open') {
                $complaint->responses()->create([
                    'user_id' => $staff->id,
                    'response' => in_array($status, ['resolved', 'closed'], true)
                        ? 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.'
                        : 'Laporan diterima dan sedang ditindaklanjuti oleh petugas terkait.',
                    'created_at' => $submitted->copy()->addDays(1),
                ]);
            }
        }
    }

    private function queue(): void
    {
        $counters = [
            ServiceCounter::firstOrCreate(['code' => 'L1'], ['name' => 'Loket 1 - Administrasi', 'is_active' => true]),
            ServiceCounter::firstOrCreate(['code' => 'L2'], ['name' => 'Loket 2 - Kependudukan', 'is_active' => true]),
        ];

        $entries = [
            ['A-001', 'served', 0], ['A-002', 'served', 1], ['A-003', 'serving', 0],
            ['A-004', 'waiting', null], ['A-005', 'waiting', null],
        ];

        foreach ($entries as $i => [$number, $status, $counterIndex]) {
            ServiceQueue::create([
                'queue_number' => $number,
                'service_counter_id' => $counterIndex !== null ? $counters[$counterIndex]->id : null,
                'resident_name' => ['Budi Santoso', 'Siti Aminah', 'Andi Pratama', 'Dewi Lestari', 'Rina Wulandari'][$i],
                'phone_number' => '0812345600'.$i,
                'status' => $status,
                'called_at' => in_array($status, ['served', 'serving'], true) ? now()->subMinutes(40 - $i * 8) : null,
                'served_at' => $status === 'served' ? now()->subMinutes(30 - $i * 8) : null,
                'queue_date' => now()->toDateString(),
            ]);
        }
    }

    private function dispositions(User $kades, User $staff, User $pembangunan): void
    {
        $complaints = Complaint::where('category', 'infrastruktur')->where('status', '!=', 'resolved')->orderBy('id')->limit(3)->get();

        $items = [
            [$complaints[0] ?? null, $pembangunan, 'Tinjau lokasi jalan berlubang RT 01 RW 03', 'Lakukan survei lokasi dan laporkan estimasi perbaikan.', 'in_progress', 3],
            [$complaints[1] ?? null, $pembangunan, 'Perbaiki lampu jalan padam di Dusun B', 'Koordinasikan penggantian lampu dengan tim PJU.', 'pending', 5],
            [$complaints[2] ?? null, $pembangunan, 'Bersihkan saluran tersumbat RT 04 RW 02', 'Jadwalkan kerja bakti bersama ketua RT.', 'pending', 2],
            [null, $staff, 'Percepat penyelesaian permohonan yang melewati SLA', 'Tinjau permohonan berstatus diproses lebih dari batas waktu.', 'in_progress', 1],
        ];

        foreach ($items as $i => [$related, $to, $subject, $instruction, $status, $dueDays]) {
            $disposition = Disposition::create([
                'disposition_number' => sprintf('DSP-%d-%03d', now()->year, $i + 1),
                'from_user_id' => $kades->id,
                'to_user_id' => $to->id,
                'related_type' => $related ? Complaint::class : null,
                'related_id' => $related?->id,
                'subject' => $subject,
                'instruction' => $instruction,
                'status' => $status,
                'due_date' => now()->addDays($dueDays)->toDateString(),
            ]);

            TaskNotification::create([
                'user_id' => $to->id,
                'notifiable_type' => Disposition::class,
                'notifiable_id' => $disposition->id,
                'title' => 'Tugas mendekati tenggat: '.$subject,
                'message' => 'Tenggat '.now()->addDays($dueDays)->translatedFormat('d F Y').'.',
                'is_completed' => false,
                'due_date' => now()->addDays($dueDays)->toDateString(),
            ]);
        }
    }

    private function notifications(User $kades, User $staff): void
    {
        $kades->notify(new GeneralNotice('Berita menunggu review', '"Bazar UMKM Akhir Pekan di Balai Desa" diajukan oleh Operator Berita Desa.', route('staff.berita.index', ['status' => 'review'], false), 'news'));
        $kades->notify(new GeneralNotice('3 pelayanan melewati SLA', 'Tinjau permohonan yang belum selesai melewati batas waktu layanan.', route('staff.pelayanan.index', [], false), 'service'));
        $staff->notify(new GeneralNotice('Permohonan surat baru', 'Ada permohonan baru yang menunggu verifikasi.', route('staff.pelayanan.index', [], false), 'service'));
    }
}

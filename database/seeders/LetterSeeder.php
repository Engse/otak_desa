<?php

namespace Database\Seeders;

use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Surat masuk/keluar DEMO untuk Sekretariat. Deterministik (tanpa mt_rand) dan idempoten.
 * Konsisten dengan aturan alur: surat "Diproses" punya disposisi terkait; surat "Selesai/Diarsipkan"
 * hanya bila seluruh disposisinya selesai; surat keluar bernomor hanya bila sudah disetujui.
 * Semua pengirim/tujuan/nomor adalah contoh (DEMO), bukan korespondensi nyata.
 */
class LetterSeeder extends Seeder
{
    public function run(): void
    {
        if (IncomingLetter::exists() || OutgoingLetter::exists()) {
            return;
        }

        $sekdes = User::where('email', 'sekdes@penambangan.test')->first();
        $admin = User::where('email', 'administrasi@penambangan.test')->first();
        $kades = User::where('email', 'kades@penambangan.test')->first();
        if (! $sekdes || ! $admin || ! $kades) {
            return; // akun demo belum ada (UserSeeder belum dijalankan)
        }

        $this->incoming($sekdes, $admin);
        $this->outgoing($admin, $kades);
    }

    private function incoming(User $sekdes, User $admin): void
    {
        // [pengirim, perihal, tindakan, prioritas, status]
        $rows = [
            ['Kecamatan Balongbendo', 'Undangan rapat koordinasi kepala desa se-kecamatan', 'Untuk dihadiri', 'high', 'new'],
            ['Dinas PMD Kabupaten Sidoarjo', 'Permintaan data profil desa tahun berjalan', 'Untuk dilaporkan', 'normal', 'new'],
            ['Puskesmas Balongbendo', 'Jadwal posyandu dan imunisasi triwulan', 'Untuk diketahui', 'low', 'new'],
            ['Polsek Balongbendo', 'Pemberitahuan kegiatan keamanan lingkungan', 'Untuk diketahui', 'normal', 'pending_disposition'],
            ['Dinas Pendidikan Kabupaten Sidoarjo', 'Pendataan anak tidak sekolah', 'Untuk ditindaklanjuti', 'high', 'pending_disposition'],
            ['Badan Permusyawaratan Desa (demo)', 'Usulan musyawarah desa perencanaan pembangunan', 'Untuk dijadwalkan', 'urgent', 'in_progress'],
            ['Dinas Pekerjaan Umum (demo)', 'Verifikasi lokasi perbaikan jalan lingkungan', 'Untuk verifikasi lapangan', 'high', 'in_progress'],
            ['Kecamatan Balongbendo', 'Permintaan laporan realisasi dana desa semester', 'Untuk dilaporkan', 'urgent', 'in_progress'],
            ['Dinas Sosial (demo)', 'Verifikasi administratif daftar penerima bantuan', 'Untuk verifikasi administratif', 'normal', 'done'],
            ['Karang Taruna Desa (demo)', 'Permohonan penggunaan balai desa untuk kegiatan pemuda', 'Untuk persetujuan', 'low', 'done'],
            ['Dinas Kominfo (demo)', 'Sosialisasi pemanfaatan sistem informasi desa', 'Untuk diketahui', 'low', 'archived'],
            ['Inspektorat Kabupaten (demo)', 'Permintaan klarifikasi dokumen perencanaan', 'Untuk klarifikasi', 'normal', 'archived'],
        ];

        $path = ['new', 'pending_disposition', 'in_progress', 'done', 'archived'];

        foreach ($rows as $i => [$sender, $subject, $action, $priority, $status]) {
            $received = now()->subDays(2 + $i * 3)->startOfDay();
            $year = (int) $received->format('Y');

            $letter = IncomingLetter::create([
                'agenda_number' => IncomingLetter::nextAgendaNumber($year),
                'letter_number' => sprintf('DEMO/%03d/%d', 100 + $i, $year),
                'sender' => $sender,
                'subject' => $subject,
                'letter_date' => $received->copy()->subDays(1 + $i % 3),
                'received_date' => $received,
                'priority' => $priority,
                'required_action' => $action,
                'status' => $status,
                'recipient_id' => $i % 2 === 0 ? $sekdes->id : $admin->id,
                'notes' => 'Surat contoh (data demo).',
                'created_by' => $admin->id,
            ]);

            // Riwayat status: setiap langkah menuju status saat ini tercatat, dengan jarak waktu yang wajar.
            $steps = array_slice($path, 0, array_search($status, $path, true) + 1);
            foreach ($steps as $n => $step) {
                DB::table('incoming_letter_logs')->insert([
                    'incoming_letter_id' => $letter->id,
                    'user_id' => $n === 0 ? $admin->id : $sekdes->id,
                    'from_status' => $n === 0 ? null : $steps[$n - 1],
                    'to_status' => $step,
                    'note' => $n === 0 ? 'Surat dicatat' : 'Data demo (seeder)',
                    'created_at' => $received->copy()->addHours(2 + $n * 20),
                ]);
            }

            // Disposisi hanya untuk surat yang sudah masuk tahap proses; "Selesai/Diarsipkan" => disposisi selesai.
            if (in_array($status, ['in_progress', 'done', 'archived'], true)) {
                $done = $status !== 'in_progress';
                Disposition::create([
                    'disposition_number' => sprintf('DSP-DEMO-L%02d', $i + 1),
                    'from_user_id' => $sekdes->id,
                    'to_user_id' => $admin->id,
                    'related_type' => IncomingLetter::class,
                    'related_id' => $letter->id,
                    'subject' => 'Tindak lanjut: '.$subject,
                    'instruction' => 'Mohon ditindaklanjuti sesuai '.strtolower($action).' (data demo).',
                    'status' => $done ? 'done' : 'in_progress',
                    'due_date' => $received->copy()->addDays($done ? 5 : 7 + ($i % 3)),
                    'completed_at' => $done ? $received->copy()->addDays(4) : null,
                ]);
            }
        }
    }

    private function outgoing(User $admin, User $kades): void
    {
        // [tujuan, perihal, persetujuan, pengiriman]
        $rows = [
            ['Kecamatan Balongbendo', 'Laporan kegiatan bulanan pemerintah desa', 'draft', 'not_sent'],
            ['Dinas PMD Kabupaten Sidoarjo', 'Penyampaian data profil desa', 'draft', 'not_sent'],
            ['Dinas Pendidikan Kabupaten Sidoarjo', 'Tanggapan pendataan anak tidak sekolah', 'submitted', 'not_sent'],
            ['Badan Permusyawaratan Desa (demo)', 'Undangan musyawarah desa', 'submitted', 'not_sent'],
            ['Seluruh Ketua RT/RW (demo)', 'Pemberitahuan jadwal kerja bakti', 'approved', 'sent'],
            ['Kecamatan Balongbendo', 'Konfirmasi kehadiran rapat koordinasi', 'approved', 'sent'],
            ['Dinas Sosial (demo)', 'Hasil verifikasi administratif penerima bantuan', 'approved', 'not_sent'],
            ['Inspektorat Kabupaten (demo)', 'Jawaban klarifikasi dokumen perencanaan', 'rejected', 'not_sent'],
        ];

        foreach ($rows as $i => [$destination, $subject, $approval, $delivery]) {
            $date = now()->subDays(1 + $i * 4)->startOfDay();
            $approved = $approval === 'approved';

            OutgoingLetter::create([
                'letter_number' => $approved ? OutgoingLetter::nextLetterNumber((int) $date->format('Y')) : null,
                'destination' => $destination,
                'subject' => $subject,
                'letter_date' => $date,
                'created_by' => $admin->id,
                'approval_status' => $approval,
                'approved_by' => in_array($approval, ['approved', 'rejected'], true) ? $kades->id : null,
                'approved_at' => in_array($approval, ['approved', 'rejected'], true) ? $date->copy()->addDay() : null,
                'rejection_reason' => $approval === 'rejected' ? 'Perihal belum sesuai dokumen sumber; mohon lengkapi rujukan dan ajukan kembali (data demo).' : null,
                'delivery_status' => $delivery,
                'sent_at' => $delivery === 'sent' ? $date->copy()->addDays(2) : null,
                'notes' => 'Surat contoh (data demo).',
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Services\AuditLogger;
use App\Services\StaffNotifier;
use App\Support\Mask;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Pengaduan publik. Nomor: ADU-2026-0001. Setelah kirim, pelapor menerima
 * nomor + kode cek acak; status hanya bisa dilihat dengan keduanya.
 * Kategori juga menampung Permohonan/Keberatan Informasi (PPID) dan WBS.
 *
 * Akun warga (opsional): bila pelapor login, pengaduan tertaut ke akunnya (user_id) sehingga
 * tanggapan petugas dikirim ke email akun yang sudah terverifikasi dan tampil di "Akun Saya".
 * Mode ANONIM: nama, NIK, kontak, dan email TIDAK ditampilkan ke petugas (lihat Complaint::
 * getReporterEmailAttribute). Tautan akun hanya dipakai internal untuk mengirim balasan ke pemiliknya.
 */
class ComplaintController extends Controller
{
    public const CATEGORIES = [
        'infrastruktur' => 'Infrastruktur & Jalan',
        'pelayanan' => 'Pelayanan Publik',
        'lingkungan' => 'Lingkungan & Kebersihan',
        'sosial' => 'Sosial & Kesejahteraan',
        'keamanan' => 'Keamanan & Ketertiban',
        'permohonan_informasi' => 'Permohonan Informasi (PPID)',
        'keberatan_informasi' => 'Keberatan Informasi (PPID)',
        'whistleblowing' => 'Whistle Blowing System',
        'lainnya' => 'Lainnya',
    ];

    public function create(Request $request)
    {
        $preset = array_key_exists((string) $request->query('kategori'), self::CATEGORIES) ? $request->query('kategori') : null;

        return view('warga.pengaduan.create', ['categories' => self::CATEGORIES, 'preset' => $preset]);
    }

    public function store(Request $request)
    {
        [$complaint, $trackingCode] = $this->persist($request);

        $redirect = redirect()->route('public.pengaduan.create')
            ->with('success', 'Pengaduan berhasil dikirim. Simpan nomor dan kode cek Anda.')
            ->with('complaint_number', $complaint->complaint_number)
            ->with('tracking_code', $trackingCode);

        // Pemilik akun dengan email terverifikasi: beri tahu ke mana balasan desa akan dikirim.
        $user = auth()->user();
        if ($user && $user->canReceiveEmail()) {
            $redirect->with('reply_email', Mask::email($user->email));
        }

        return $redirect;
    }

    /**
     * Validasi + simpan pengaduan (dipakai form web dan POST /api/complaints).
     *
     * @return array{0:Complaint,1:string} [pengaduan, kode cek]
     */
    public function persist(Request $request): array
    {
        $isAnonymous = $request->boolean('is_anonymous');

        $validated = $request->validate([
            'reporter_name' => [$isAnonymous ? 'nullable' : 'required', 'string', 'max:255'],
            'reporter_nik' => ['nullable', 'regex:/^\d{16}$/'],
            'reporter_contact' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'in:'.implode(',', array_keys(self::CATEGORIES))],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'location' => ['nullable', 'string', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'reporter_nik.regex' => 'NIK harus 16 digit angka (boleh dikosongkan).',
            'attachment.mimes' => 'Lampiran harus berformat JPG, PNG, atau PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $attachment = $request->hasFile('attachment') ? $request->file('attachment')->store('complaints', 'local') : null;
        $trackingCode = Str::upper(Str::random(6));

        $complaint = null;
        for ($attempt = 0; $attempt < 4 && ! $complaint; $attempt++) {
            try {
                $complaint = Complaint::create([
                    'complaint_number' => $this->nextNumber(),
                    'tracking_code' => $trackingCode,
                    'user_id' => auth()->id(), // tautan akun (untuk balasan); disembunyikan dari petugas bila anonim
                    'is_anonymous' => $isAnonymous,
                    'reporter_name' => $isAnonymous ? 'Anonim' : $validated['reporter_name'],
                    'reporter_nik' => $isAnonymous ? null : ($validated['reporter_nik'] ?? null),
                    'reporter_contact' => $isAnonymous ? null : ($validated['reporter_contact'] ?? null),
                    'category' => $validated['category'],
                    'subject' => $validated['subject'],
                    'description' => $validated['description'],
                    'attachment' => $attachment,
                    'location' => $validated['location'] ?? null,
                    'status' => 'open',
                    'priority' => $validated['category'] === 'whistleblowing' ? 'high' : 'medium',
                    'submitted_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt === 3) {
                    throw $e;
                }
            }
        }

        AuditLogger::log('create', 'pengaduan', $complaint, 'Pengaduan publik '.$complaint->complaint_number.' ('.$complaint->category.')');
        StaffNotifier::toPermission(['complaint.manage'], 'Pengaduan baru', $complaint->complaint_number.': '.Str::limit($complaint->subject, 70), route('staff.kantor.pengaduan.show', $complaint->id), 'complaint');

        return [$complaint, $trackingCode];
    }

    public function status(Request $request)
    {
        $number = strtoupper(trim((string) $request->query('nomor')));
        $code = strtoupper(trim((string) $request->query('kode')));

        $complaint = null;
        $notFound = false;

        if ($number !== '' || $code !== '') {
            $candidate = Complaint::where('complaint_number', $number)->with('responses.user')->first();
            $complaint = $candidate && $candidate->tracking_code && hash_equals((string) $candidate->tracking_code, $code) ? $candidate : null;
            $notFound = $complaint === null;
        }

        return view('warga.pengaduan.status', [
            'complaint' => $complaint,
            'notFound' => $notFound,
            'categories' => self::CATEGORIES,
        ]);
    }

    private function nextNumber(): string
    {
        $year = now()->year;
        $last = Complaint::where('complaint_number', 'like', "ADU-{$year}-%")->orderByDesc('complaint_number')->value('complaint_number');
        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return sprintf('ADU-%d-%04d', $year, $sequence);
    }
}

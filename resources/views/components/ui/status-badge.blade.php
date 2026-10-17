{{--
    Badge status universal - memetakan berbagai enum status di seluruh
    modul (pelayanan, pengaduan, disposisi, antrean, program, dokumen,
    alert) ke satu tampilan konsisten. Menghindari duplikasi styling
    badge di tiap halaman list.
--}}
@props(['status'])

@php
$map = [
    // Pelayanan Masyarakat (letter_requests.status)
    'submitted'   => ['bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300', 'Diajukan'],
    'verified'    => ['bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300', 'Diverifikasi'],
    'processing'  => ['bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'Diproses'],
    'needs_revision' => ['bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300', 'Perlu Perbaikan'],
    'review'      => ['bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'Menunggu Review'],
    'approved'    => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', 'Disetujui'],
    'rejected'    => ['bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300', 'Ditolak'],
    'completed'   => ['bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300', 'Selesai'],
    // Pengaduan (complaints.status)
    'open'        => ['bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300', 'Terbuka'],
    'in_progress' => ['bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'Diproses'],
    'resolved'    => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', 'Terselesaikan'],
    'closed'      => ['bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'Ditutup'],
    // Disposisi (dispositions.status)
    'pending'     => ['bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'Menunggu'],
    'done'        => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', 'Selesai'],
    // Program desa (village_programs.status)
    'planned'     => ['bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300', 'Rencana'],
    'ongoing'     => ['bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300', 'Berjalan'],
    'delayed'     => ['bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300', 'Terhambat'],
    // Antrean (service_queues.status)
    'waiting'     => ['bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300', 'Menunggu'],
    'called'      => ['bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'Dipanggil'],
    'serving'     => ['bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300', 'Dilayani'],
    'served'      => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', 'Selesai'],
    'skipped'     => ['bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'Dilewati'],
    'canceled'    => ['bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300', 'Dibatalkan'],
    // Dokumen (documents.status) & Alert (document_alerts.status)
    'draft'       => ['bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'Draf'],
    'published'   => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', 'Diterbitkan'],
    'archived'    => ['bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'Diarsipkan'],
    'active'      => ['bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300', 'Aktif'],
    'ignored'     => ['bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'Diabaikan'],
    // Database Desa (residents.data_status) - kunci diawali "data_" agar tidak bentrok dengan 'verified' milik layanan surat
    'data_verified'           => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', 'Terverifikasi'],
    'data_needs_verification' => ['bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'Perlu Verifikasi'],
    // Sekretariat (kunci berawalan agar tidak bentrok dengan status modul lain). Status tidak hanya dibedakan lewat warna: selalu ada label teks.
    'mail_new'                 => ['bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300', 'Baru Diterima'],
    'mail_pending_disposition' => ['bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'Menunggu Disposisi'],
    'mail_in_progress'         => ['bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300', 'Diproses'],
    'mail_done'                => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', 'Selesai'],
    'mail_archived'            => ['bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'Diarsipkan'],
    'mail_draft'               => ['bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'Draft'],
    'mail_submitted'           => ['bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'Menunggu Persetujuan'],
    'mail_approved'            => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', 'Disetujui'],
    'mail_rejected'            => ['bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300', 'Ditolak'],
    'mail_not_sent'            => ['bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'Belum Dikirim'],
    'mail_sent'                => ['bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', 'Terkirim'],
    'prio_low'                 => ['bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'Rendah'],
    'prio_normal'              => ['bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300', 'Normal'],
    'prio_high'                => ['bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300', 'Tinggi'],
    'prio_urgent'              => ['bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300', 'Mendesak'],
][$status] ?? ['bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300', ucfirst(str_replace('_', ' ', $status))];
@endphp

<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $map[0] }}">
    {{ $map[1] }}
</span>

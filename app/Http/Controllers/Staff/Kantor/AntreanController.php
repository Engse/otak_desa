<?php

namespace App\Http\Controllers\Staff\Kantor;

use App\Http\Controllers\Controller;
use App\Models\ServiceQueue;
use Illuminate\Http\Request;

/**
 * Modul 4: Antrean Pelayanan. callNext()/updateStatus() sebelumnya TODO
 * murni (route closure Project A cuma `return back()->with('success', ...)`
 * tanpa pernah menyentuh tabel service_queues).
 */
class AntreanController extends Controller
{
    /**
     * Catatan: enum status asli mencakup 'serving', tapi UI antrean/index.blade.php
     * hanya punya aksi untuk transisi (waiting|called) -> served secara langsung
     * (tidak pernah mengarahkan ke 'serving'), jadi status 'called' dipakai sebagai
     * indikator "sedang ditangani" di kartu ringkasan supaya konsisten dengan alur
     * yang benar-benar bisa dicapai lewat tombol yang ada.
     */
    public function index()
    {
        $queues = ServiceQueue::with('counter', 'letterType')
            ->whereDate('queue_date', today())
            ->orderBy('queue_number')
            ->get();

        return view('staff.kantor.antrean.index', [
            'queues' => $queues,
            'currentlyServing' => $queues->firstWhere('status', 'called'),
        ]);
    }

    public function callNext(Request $request)
    {
        // Tandai yang sedang dipanggil (bila ada) sebagai selesai dilayani dulu.
        ServiceQueue::whereDate('queue_date', today())->where('status', 'called')
            ->update(['status' => 'served', 'served_at' => now()]);

        $next = ServiceQueue::whereDate('queue_date', today())
            ->where('status', 'waiting')->orderBy('queue_number')->first();

        if (! $next) {
            return back()->with('info', 'Tidak ada antrean yang menunggu.');
        }

        $next->update(['status' => 'called', 'called_at' => now()]);

        return back()->with('success', "Antrean {$next->queue_number} ({$next->resident_name}) dipanggil.");
    }

    public function updateStatus(Request $request, ServiceQueue $queue)
    {
        $validated = $request->validate(['status' => 'required|in:waiting,called,serving,served,skipped,canceled']);

        $queue->update(array_merge($validated, [
            'served_at' => $validated['status'] === 'served' ? now() : $queue->served_at,
        ]));

        return back()->with('success', 'Status antrean diperbarui.');
    }
}

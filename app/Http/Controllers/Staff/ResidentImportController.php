<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\ResidentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import penduduk CSV: Unggah -> Pratinjau (error per baris) -> Konfirmasi -> Simpan (satu transaksi) -> Ringkasan.
 * Berkas sementara disimpan di disk PRIVAT (storage/app/private/imports), dirujuk lewat token acak di sesi,
 * dan SELALU divalidasi ulang saat konfirmasi (klien tidak dipercaya).
 */
class ResidentImportController extends Controller
{
    private const SESSION_KEY = 'resident_import';

    public function form()
    {
        return view('staff.database.import', ['columns' => array_keys(ResidentImportService::COLUMNS), 'maxRows' => ResidentImportService::MAX_ROWS]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach (ResidentImportService::templateRows() as $row) {
                fputcsv($out, $row, ',', '"', '\\');
            }
            fclose($out);
        }, 'contoh-impor-penduduk-demo.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:1024', 'mimes:csv,txt'],
        ], [], ['file' => 'berkas CSV']);

        $this->discard($request);

        $token = Str::random(40);
        Storage::disk('local')->putFileAs('imports', $request->file('file'), $token.'.csv');
        $request->session()->put(self::SESSION_KEY, [
            'token' => $token,
            'name' => mb_substr($request->file('file')->getClientOriginalName(), 0, 120),
        ]);

        AuditLogger::log('import_upload', 'penduduk', 'residents', 'Mengunggah berkas impor penduduk (belum disimpan)');

        return redirect()->route('staff.database.import.preview');
    }

    public function preview(Request $request, ResidentImportService $service)
    {
        $path = $this->currentPath($request);
        if (! $path) {
            return redirect()->route('staff.database.import.form')->with('error', 'Tidak ada berkas impor yang menunggu. Unggah berkas CSV terlebih dahulu.');
        }

        $parsed = $service->parse(Storage::disk('local')->path($path));

        return view('staff.database.import-preview', [
            'fileName' => $request->session()->get(self::SESSION_KEY.'.name'),
            'parsed' => $parsed,
            'shown' => array_slice($parsed['rows'], 0, 200),
        ]);
    }

    public function commit(Request $request, ResidentImportService $service): RedirectResponse
    {
        $path = $this->currentPath($request);
        if (! $path) {
            return redirect()->route('staff.database.import.form')->with('error', 'Berkas impor tidak ditemukan atau sudah diproses.');
        }

        $parsed = $service->parse(Storage::disk('local')->path($path));
        if ($parsed['fatal'] && ! $parsed['rows']) {
            return redirect()->route('staff.database.import.preview')->with('error', $parsed['fatal']);
        }
        if ($parsed['valid'] === 0) {
            return redirect()->route('staff.database.import.preview')->with('error', 'Tidak ada baris valid untuk diimpor.');
        }

        $summary = $service->commit($parsed['rows']);

        $this->discard($request);

        AuditLogger::log('import', 'penduduk', 'residents', "Impor penduduk: {$summary['created']} ditambahkan, {$summary['skipped']} dilewati", $summary);

        return redirect()->route('staff.database.penduduk.index', ['data_status' => 'needs_verification'])
            ->with('success', "Impor selesai: {$summary['created']} penduduk ditambahkan (status: perlu verifikasi), {$summary['skipped']} baris dilewati karena error.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->discard($request);

        return redirect()->route('staff.database.import.form')->with('info', 'Impor dibatalkan. Berkas sementara dihapus.');
    }

    /** Path berkas sementara milik sesi ini, atau null bila tidak ada/token tidak valid. */
    private function currentPath(Request $request): ?string
    {
        $token = $request->session()->get(self::SESSION_KEY.'.token');
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }

        $path = 'imports/'.$token.'.csv';

        return Storage::disk('local')->exists($path) ? $path : null;
    }

    private function discard(Request $request): void
    {
        if ($path = $this->currentPath($request)) {
            Storage::disk('local')->delete($path);
        }
        $request->session()->forget(self::SESSION_KEY);
    }
}

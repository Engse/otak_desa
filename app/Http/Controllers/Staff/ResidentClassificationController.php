<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\ResidentClassificationService;

/**
 * Klasifikasi & Clustering Sederhana Warga (Data Science — jobdesk).
 * Semua output adalah data agregat — tidak ada data identitas individu.
 * Route: GET /staff/database-desa/klasifikasi
 */
class ResidentClassificationController extends Controller
{
    public function index(ResidentClassificationService $classifier)
    {
        return view('staff.database.klasifikasi', [
            'age'       => $classifier->ageSummary(),
            'vulnerable' => $classifier->vulnerableSummary(),
            'regional'  => $classifier->regionalSegmentation(),
            'occupation' => $classifier->occupationDistribution(),
            'education' => $classifier->educationDistribution(),
        ]);
    }
}

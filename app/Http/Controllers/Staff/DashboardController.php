<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AiMessage;
use App\Models\DocumentAlert;
use App\Services\DashboardProfile;
use Illuminate\Http\Request;

/**
 * Dashboard staf per role. KPI, aksi cepat, dan "Tugas Saya" disusun DashboardProfile menurut jabatan dan
 * izin pengguna (KPI yang tidak boleh dibuka tidak ditampilkan). Kepala Desa memakai kades.dashboard.
 */
class DashboardController extends Controller
{
    public function index(Request $request, DashboardProfile $profiles)
    {
        $user = $request->user();

        return view('staff.dashboard.index', [
            'profile' => $profiles->for($user),
            // Panel pendukung hanya untuk yang berizin: sebelumnya tampil untuk semua staf.
            'activeAlerts' => $user->hasPermission('document.view') ? DocumentAlert::active()->latest()->limit(6)->get() : collect(),
            'recentAiMessages' => $user->hasPermission('ai.use') ? AiMessage::where('role', 'assistant')->latest('created_at')->limit(6)->get() : collect(),
        ]);
    }
}

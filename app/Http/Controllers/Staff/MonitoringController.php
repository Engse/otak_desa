<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BudgetRealization;
use App\Models\DevelopmentProgress;
use App\Models\VillageProgram;

class MonitoringController extends Controller
{
    public function index()
    {
        return view('staff.monitoring.index', [
            'programs' => VillageProgram::with('pic')->latest()->get(),
        ]);
    }

    public function anggaran()
    {
        return view('staff.monitoring.anggaran', [
            'realizations' => BudgetRealization::with('program')->orderByDesc('period_year')->orderByDesc('period_month')->get(),
        ]);
    }

    public function pembangunan()
    {
        return view('staff.monitoring.pembangunan', [
            'progresses' => DevelopmentProgress::with('program', 'reporter')->latest('reported_at')->get(),
        ]);
    }
}

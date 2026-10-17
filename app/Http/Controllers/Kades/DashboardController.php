<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Document;
use App\Models\DocumentAlert;
use App\Models\Family;
use App\Models\LetterRequest;
use App\Models\News;
use App\Models\TaskNotification;
use App\Models\VillageEvent;
use App\Services\InsightService;
use App\Services\ServiceSla;
use App\Services\StatisticsService;
use App\Support\Series;
use Illuminate\Support\Facades\Auth;

/**
 * Dashboard Kepala Desa: ringkasan eksekutif. Seluruh angka & "AI Insight"
 * berasal dari data terstruktur (lihat InsightService), bukan karangan AI.
 */
class DashboardController extends Controller
{
    public function index(StatisticsService $stats, InsightService $insights, ServiceSla $sla)
    {
        $overview = $stats->overview();
        $budget = $stats->budgetSummary();
        $programs = $insights->programRows();
        $activePrograms = $programs->whereIn('status', ['ongoing', 'delayed']);

        $months = Series::months(6);
        $letterTrend = Series::countByMonth(LetterRequest::pluck('submitted_at'), $months);
        $complaintTrend = Series::countByMonth(Complaint::pluck('submitted_at'), $months);

        return view('kades.dashboard.index', [
            'kpis' => [
                'population' => $overview['population'],
                'families' => Family::count(),
                'letters_overdue' => $sla->overdueCount(),
                'letters_total' => $overview['letters_total'],
                'letters_open' => $overview['letters_open'],
                'complaints_total' => $overview['complaints_total'],
                'complaints_open' => $overview['complaints_total'] - $overview['complaints_done'],
                'programs' => $overview['programs'],
                'avg_progress' => $activePrograms->isNotEmpty() ? (int) round($activePrograms->avg('progress')) : 0,
                'budget_planned' => $budget['planned'],
                'budget_realized' => $budget['realized'],
                'documents' => Document::where('status', 'published')->count(),
                'documents_incomplete' => DocumentAlert::active()->count(),
                'news_pending' => News::where('status', 'review')->count(),
            ],
            'budget' => $budget,
            'insights' => $insights->kadesInsights(),
            'programs' => $programs->sortByDesc('progress')->values()->take(7),
            'chart' => [
                'labels' => Series::labels($months),
                'letters' => $letterTrend,
                'complaints' => $complaintTrend,
            ],
            'latestNews' => News::with('newsCategory')->published()->latest('published_at')->limit(4)->get(),
            'pendingNews' => News::with('newsCategory', 'author')->where('status', 'review')->latest('updated_at')->limit(3)->get(),
            'events' => VillageEvent::where('start_at', '>=', now())->orderBy('start_at')->limit(5)->get(),
            'notifications' => TaskNotification::where('user_id', Auth::id())->where('is_completed', false)->latest()->limit(5)->get(),
        ]);
    }
}

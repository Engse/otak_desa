<?php

namespace App\Http\Controllers;

use App\Models\VillageEvent;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Kalender agenda publik (grid bulanan + daftar). Hanya agenda bertanda publik. */
class AgendaController extends Controller
{
    public function index(Request $request)
    {
        try {
            $month = Carbon::createFromFormat('Y-m-d', $request->query('bulan', now()->format('Y-m')).'-01')->startOfMonth();
        } catch (\Throwable $e) {
            $month = now()->startOfMonth();
        }

        $events = VillageEvent::where('is_public', true)
            ->whereBetween('start_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->orderBy('start_at')->get();

        $byDay = $events->groupBy(fn ($e) => $e->start_at->format('Y-m-d'));

        $weeks = [];
        $cursor = $month->copy()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        while ($cursor->lte($end)) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $week[] = [
                    'date' => $cursor->copy(),
                    'in_month' => $cursor->month === $month->month,
                    'events' => $byDay->get($cursor->format('Y-m-d'), collect()),
                ];
                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        return view('warga.agenda.index', [
            'month' => $month,
            'weeks' => $weeks,
            'events' => $events,
            'prev' => $month->copy()->subMonth()->format('Y-m'),
            'next' => $month->copy()->addMonth()->format('Y-m'),
            'upcoming' => VillageEvent::where('is_public', true)->where('start_at', '>=', now())->orderBy('start_at')->limit(6)->get(),
        ]);
    }
}

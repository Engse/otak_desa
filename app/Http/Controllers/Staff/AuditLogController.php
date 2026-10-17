<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::query()
            ->when($request->query('module'), fn ($q, $m) => $q->where('module', $m))
            ->when($request->query('action'), fn ($q, $a) => $q->where('action', $a))
            ->when($request->query('q'), function ($q, $term) {
                $like = '%'.mb_strtolower($term).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(user_name) LIKE ?', [$like])->orWhereRaw('LOWER(description) LIKE ?', [$like])->orWhere('ip_address', 'like', $like));
            })
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('staff.audit.index', [
            'logs' => $logs,
            'modules' => AuditLog::query()->select('module')->distinct()->orderBy('module')->pluck('module'),
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}

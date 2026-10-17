<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\StaffSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Endpoint JSON pencarian global topbar staf (hasil dibatasi izin pengguna). */
class GlobalSearchController extends Controller
{
    public function __invoke(Request $request, StaffSearchService $search): JsonResponse
    {
        $term = $request->query('q');
        $term = is_string($term) ? mb_substr(trim($term), 0, 80) : '';

        return response()->json([
            'query' => $term,
            'min_length' => StaffSearchService::MIN_LENGTH,
            'groups' => $search->search($request->user(), $term),
        ]);
    }
}

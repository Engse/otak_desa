<?php

namespace App\Http\Controllers;

use App\Services\SearchService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, SearchService $search)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'mode' => ['nullable', 'in:keyword,ai'],
        ]);

        $term = trim((string) ($validated['q'] ?? ''));
        $mode = $validated['mode'] ?? 'keyword';
        $results = $search->search($term, $mode);

        return view('warga.search.index', [
            'term' => $term,
            'mode' => $mode,
            'results' => $results,
            'total' => collect($results)->sum(fn ($c) => $c->count()),
        ]);
    }
}

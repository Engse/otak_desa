<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\NewsCategory;
use Illuminate\Http\Request;

/** Berita publik: hanya status "published" dengan tanggal terbit yang sudah tiba. */
class NewsController extends Controller
{
    public function index(Request $request)
    {
        $categorySlug = $request->query('kategori');
        $tagSlug = $request->query('tag');
        $term = trim((string) $request->query('q'));

        $news = News::published()->villageOnly()->with('newsCategory')
            ->when($categorySlug, fn ($q, $slug) => $q->whereHas('newsCategory', fn ($c) => $c->where('slug', $slug)))
            ->when($tagSlug, fn ($q, $slug) => $q->whereHas('tags', fn ($t) => $t->where('slug', $slug)))
            ->search($term)
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('warga.berita.index', [
            'news' => $news,
            'categories' => NewsCategory::withCount(['news' => fn ($q) => $q->published()->villageOnly()])->orderBy('sort_order')->get(),
            'activeCategory' => $categorySlug ? NewsCategory::where('slug', $categorySlug)->first() : null,
            'term' => $term,
            'tag' => $tagSlug,
        ]);
    }

    public function show(string $slug)
    {
        $news = News::published()->with(['newsCategory', 'author', 'tags'])->where('slug', $slug)->firstOrFail();

        News::withoutTimestamps(fn () => $news->increment('views_count'));

        return view('warga.berita.show', [
            'news' => $news,
            'related' => News::published()->villageOnly()->where('id', '!=', $news->id)
                ->when($news->category_id, fn ($q, $c) => $q->where('category_id', $c))
                ->latest('published_at')->limit(3)->get(),
            'categoryCounts' => NewsCategory::withCount(['news' => fn ($q) => $q->published()->villageOnly()])->orderBy('sort_order')->get(),
            'preview' => false,
        ]);
    }
}

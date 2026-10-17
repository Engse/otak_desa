<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        $category = array_key_exists((string) $request->query('kategori'), GalleryItem::CATEGORIES) ? $request->query('kategori') : null;

        return view('warga.galeri.index', [
            'items' => GalleryItem::published()->with('media')
                ->when($category, fn ($q, $c) => $q->where('category', $c))
                ->orderBy('sort_order')->latest('taken_at')->paginate(12)->withQueryString(),
            'categories' => GalleryItem::CATEGORIES,
            'activeCategory' => $category,
        ]);
    }
}

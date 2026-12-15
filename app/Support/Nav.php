<?php

namespace App\Support;

use App\Models\Document;
use App\Models\SakipReport;
use Illuminate\Support\Facades\Schema;

/** Helper untuk merender navigasi portal dari config/portal_nav.php. */
class Nav
{
    /** @return array<int, array<string, mixed>> */
    public static function items(): array
    {
        return self::resolveItems(config('portal_nav', []));
    }

    /**
     * Daftar tahun SAKIP secara dinamis dari database (sakip_reports & dokumen bertag/judul SAKIP),
     * dengan fallback tahun relevan jika tabel belum terisi.
     *
     * @return array<int, int>
     */
    public static function sakipYears(): array
    {
        $fallback = [2026, 2025, 2024, 2023];

        try {
            $years = collect();

            if (Schema::hasTable('sakip_reports')) {
                $years = $years->merge(
                    SakipReport::query()->whereNotNull('year')->distinct()->pluck('year')
                );
            }

            if (Schema::hasTable('documents')) {
                $sakipDocs = Document::public()
                    ->whereNotNull('year')
                    ->get(['year', 'title', 'tags'])
                    ->filter(function (Document $doc) {
                        if (str_contains(mb_strtolower((string) $doc->title), 'sakip')) {
                            return true;
                        }
                        foreach ((array) $doc->tags as $tag) {
                            if (mb_strtolower((string) $tag) === 'sakip') {
                                return true;
                            }
                        }

                        return false;
                    })
                    ->pluck('year');

                $years = $years->merge($sakipDocs);
            }

            $resolved = $years
                ->map(fn ($year) => (int) $year)
                ->filter(fn (int $year) => $year >= 2000 && $year <= 2100)
                ->unique()
                ->sortDesc()
                ->values()
                ->all();

            return $resolved !== [] ? $resolved : $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private static function resolveItems(array $items): array
    {
        return array_map(function (array $item) {
            if (! empty($item['sakip_years'])) {
                $item['children'] = array_map(
                    fn (int $year) => ['label' => (string) $year, 'route' => 'public.sakip', 'params' => ['year' => $year]],
                    self::sakipYears()
                );

                return $item;
            }

            if (! empty($item['children']) && is_array($item['children'])) {
                $item['children'] = self::resolveItems($item['children']);
            }

            return $item;
        }, $items);
    }

    /** @param  array<string, mixed>  $item */
    public static function url(array $item): string
    {
        if (isset($item['page'])) {
            return route('public.page', ['section' => $item['page'][0], 'slug' => $item['page'][1]]);
        }

        if (isset($item['route'])) {
            $url = route($item['route'], $item['params'] ?? []);
            if (! empty($item['query'])) {
                $url .= '?'.http_build_query($item['query']);
            }

            return $url;
        }

        return $item['url'] ?? '#';
    }

    /** @param  array<string, mixed>  $item */
    public static function isActive(array $item): bool
    {
        if (isset($item['children'])) {
            foreach ($item['children'] as $child) {
                if (self::isActive($child)) {
                    return true;
                }
            }

            return false;
        }

        if (! isset($item['page']) && ! isset($item['route'])) {
            return false;
        }

        $current = request()->url();
        $target = strtok(self::url($item), '?');

        if (isset($item['route']) && $item['route'] === 'public.home') {
            return request()->routeIs('public.home');
        }

        if (isset($item['route']) && $item['route'] === 'public.statistik'
            && request()->routeIs('public.statistik')
            && request()->route('kind') === null
            && (($item['params']['kind'] ?? null) === 'penduduk')) {
            return true;
        }

        if (isset($item['route'], $item['query'])) {
            if ($item['query']) {
                return $current === $target && request()->query(array_key_first($item['query'])) === reset($item['query']);
            }

            if ($item['route'] === 'public.knowledge.index') {
                return $current === $target && ! request()->filled('category');
            }

            if ($item['route'] === 'public.berita.index') {
                return $current === $target && ! request()->filled('kategori');
            }
        }

        return $current === $target;
    }
}

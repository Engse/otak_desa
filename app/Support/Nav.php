<?php

namespace App\Support;

/** Helper untuk merender navigasi portal dari config/portal_nav.php. */
class Nav
{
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

        if (isset($item['route'], $item['query']) && $item['query']) {
            return $current === $target && request()->query(array_key_first($item['query'])) === reset($item['query']);
        }

        return $current === $target;
    }
}

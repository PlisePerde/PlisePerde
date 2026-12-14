<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Routing\SiteUrl;

/**
 * The menu behind a group item of a breadcrumb (breadcrumb.blade.php): the pages of the group the item names. Every page type
 * hands over the cards or links it already lists for its group; this turns them into one shape and marks the page the visitor is on.
 *
 * @phpstan-type Crumb array{label: string, url?: string, menu?: list<array{label: string, url: string, current: bool}>}
 */
final readonly class BreadcrumbMenus
{
    /**
     * @param  list<Crumb>  $crumbs  the trail as crumbs() returns it
     * @param  int  $index  the item that becomes the menu
     * @param  list<array<string, mixed>>  $items  cards or links of the group: a `title`, `name` or `label`, and a `path` or `url`
     * @return list<Crumb>
     */
    public function attach(array $crumbs, int $index, array $items, string $currentPath): array
    {
        if (! isset($crumbs[$index]['url']) || $items === []) {
            return $crumbs;
        }

        $menu = [];

        foreach ($items as $item) {
            $label = trim((string) ($item['title'] ?? $item['name'] ?? $item['label'] ?? ''));
            $url = SiteUrl::relative((string) ($item['path'] ?? $item['url'] ?? ''));

            if ($label !== '' && $url !== '') {
                $menu[] = ['label' => $label, 'url' => $url, 'current' => rtrim((string) parse_url($url, PHP_URL_PATH), '/') === rtrim($currentPath, '/')];
            }
        }

        if (count($menu) > 0) {
            $crumbs[$index]['menu'] = $menu;
        }

        return $crumbs;
    }
}

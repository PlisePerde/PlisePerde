<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Services\Routing\ContentLinkScanner;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\InternalLinkCheck;
use Illuminate\Support\Facades\DB;

/**
 * What would lead nowhere if a page left the site: menu entries pointing at it, and campaign buttons and texts linking to one
 * of its addresses (BU-05).
 */
final readonly class PageReferences
{
    public function __construct(private ContentLinkScanner $scanner, private InternalLinkCheck $links, private ContentUrl $urls) {}

    /**
     * @return array{menus: int, banners: int, texts: int}
     */
    public function of(int $pageId): array
    {
        $paths = DB::table('slugs')->where('page_id', $pageId)->get(['slug', 'locale'])->mapWithKeys(fn (object $row): array => [$this->urls->path((string) $row->slug, (string) $row->locale) => true])->all();
        $points = fn (?string $link): bool => is_string($link) && isset($paths[(string) $this->links->pathOf($link)]);
        $banners = DB::table('banner_translations')->get(['banner_id', 'primary_url', 'secondary_url'])->filter(static fn (object $row): bool => $points($row->primary_url) || $points($row->secondary_url))->unique('banner_id')->count();
        $texts = [];

        foreach ($this->scanner->links() as $found) {
            if (($found['type'] !== 'page' || $found['id'] !== $pageId) && $points($found['link'])) {
                $texts[$found['type'].':'.$found['id']] = true;
            }
        }

        return ['menus' => DB::table('menu_items')->where('page_id', $pageId)->count(), 'banners' => $banners, 'texts' => count($texts)];
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Content\RelatedLinks;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Checks the related links (ADR-0789): stored links to pages that are no longer live (never shown, removed by the next refresh), pages
 * of automatic mode without a link, and with a base address every distinct link address, which must answer 200 without a redirect.
 */
final readonly class RelatedLinkAuditor
{
    public function __construct(private RelatedLinkSets $sets, private RelatedLinkCandidates $candidates, private Locales $locales) {}

    /**
     * @return array{checked: int, addresses: int, empty: list<string>, stale: list<string>, broken: list<string>}
     */
    public function run(?string $base = null): array
    {
        RelatedLinkCandidates::flush();
        $stale = [];
        $empty = [];
        $broken = [];
        $addresses = [];
        $checked = 0;

        DB::table('related_links')->orderBy('id')->chunkById(500, function ($rows) use (&$stale): void {
            foreach ($rows as $row) {
                /** @var array{source_type: string, source_id: int, locale: string, target_type: string, target_id: int} $values */
                $values = (array) $row;

                if ($this->candidates->find($values['target_type'], (int) $values['target_id'], $values['locale']) === null && $this->candidates->find($values['source_type'], (int) $values['source_id'], $values['locale']) !== null) {
                    $stale[] = $values['locale'].' '.$values['source_type'].'#'.$values['source_id'].' -> '.$values['target_type'].'#'.$values['target_id'];
                }
            }
        });

        foreach ($this->locales->active() as $locale) {
            foreach (['product' => Product::class, 'category' => Category::class, 'page' => Page::class, 'post' => Post::class] as $type => $class) {
                $class::query()->orderBy('id')->chunkById(200, function ($models) use ($type, $locale, &$checked, &$empty, &$addresses): void {
                    foreach ($models as $model) {
                        $id = (int) $model->getKey();
                        $own = $this->candidates->find($type, $id, $locale->code);

                        if ($own === null) {
                            continue;
                        }

                        $links = $this->sets->for($type, $id, $locale->code);
                        $checked += count($links);

                        if ($links === [] && $this->sets->mode($type, $id, $locale->code) === 'auto') {
                            $empty[] = $locale->code.' '.$type.'#'.$id.' '.$own['url'];
                        }

                        foreach ($links as $link) {
                            $addresses[$link->url] = true;
                        }
                    }
                });
            }
        }

        if ($base !== null && $base !== '') {
            foreach (array_keys($addresses) as $path) {
                $status = $this->status(rtrim($base, '/').$path);

                if ($status !== 200) {
                    $broken[] = $path.' answered '.$status;
                }
            }
        }

        return ['checked' => $checked, 'addresses' => count($addresses), 'empty' => $empty, 'stale' => $stale, 'broken' => $broken];
    }

    private function status(string $address): int
    {
        try {
            return Http::withoutRedirecting()->timeout(config()->integer('internal_links.audit_timeout_seconds'))->get($address)->status();
        } catch (Throwable) {
            return 0;
        }
    }
}

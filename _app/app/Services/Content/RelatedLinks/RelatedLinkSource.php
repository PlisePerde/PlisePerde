<?php

declare(strict_types=1);

namespace App\Services\Content\RelatedLinks;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\Content\RichText;

/**
 * What a page says in one language, for the engine: its title, summary and plain text, and the internal addresses its text already links.
 */
final readonly class RelatedLinkSource
{
    /** Block fields that hold layout or media, never prose. */
    private const array SKIPPED_KEYS = ['type', 'level', 'ordered', 'image', 'images', 'icon', 'id', 'v', 'media', 'src', 'alt', 'variant', 'style', 'align', 'columns'];

    public function model(string $type, int $id): Product|Category|Page|Post|null
    {
        return match ($type) {
            'product' => Product::query()->with('translations')->find($id),
            'category' => Category::query()->with('translations')->find($id),
            'page' => Page::query()->with('translations')->find($id),
            'post' => Post::query()->with('translations')->find($id),
            default => null,
        };
    }

    /**
     * @return array{title: string, summary: string, body: string, links: list<string>, group: string}|null null while the page has no text in the language
     */
    public function read(string $type, int $id, string $locale): ?array
    {
        $model = $this->model($type, $id);
        $translation = $model?->translation($locale);

        if ($model === null || $translation === null) {
            return null;
        }

        [$title, $summary, $extra] = match ($type) {
            'page' => [(string) $translation->getAttribute('title'), (string) $translation->getAttribute('summary'), ''],
            'post' => [(string) $translation->getAttribute('title'), (string) $translation->getAttribute('excerpt'), ''],
            'product' => [(string) $translation->getAttribute('name'), (string) $translation->getAttribute('short_description'), (string) $translation->getAttribute('description')],
            default => [(string) $translation->getAttribute('name'), '', (string) $translation->getAttribute('description')],
        };

        $blocks = $translation->getAttribute('content_blocks');
        $blocks = is_string($blocks) ? json_decode($blocks, true) : $blocks;
        $texts = [RichText::plain($extra)];
        $links = $this->hrefs($extra);

        if (is_array($blocks)) {
            $this->collect($blocks, $texts, $links);
        }

        return [
            'title' => $title,
            'summary' => RichText::plain($summary),
            'body' => trim(implode("\n", array_filter($texts))),
            'links' => array_values(array_unique($links)),
            'group' => $model instanceof Page ? 'page:'.$model->kind : $type,
        ];
    }

    /**
     * @param  array<mixed>  $node
     * @param  list<string>  $texts
     * @param  list<string>  $links
     */
    private function collect(array $node, array &$texts, array &$links): void
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $this->collect($value, $texts, $links);

                continue;
            }

            if (! is_string($value) || (is_string($key) && in_array($key, self::SKIPPED_KEYS, true))) {
                continue;
            }

            if (is_string($key) && in_array($key, ['url', 'href', 'link'], true)) {
                $links[] = $value;

                continue;
            }

            if (strlen($value) > 2 && ! str_starts_with($value, '/') && ! str_starts_with($value, 'http')) {
                $texts[] = RichText::plain($value);
                array_push($links, ...$this->hrefs($value));
            }
        }
    }

    /**
     * @return list<string>
     */
    private function hrefs(string $html): array
    {
        preg_match_all('/href\s*=\s*["\']([^"\']+)["\']/i', $html, $found);

        return $found[1];
    }
}

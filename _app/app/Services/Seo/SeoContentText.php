<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\LegalDocument;
use App\Models\Media as LibraryMedia;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Content\RichText;
use App\Services\Media\MediaForLocale;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The plain texts of a content item in one language: what the SERP preview falls back to and what the focus keyword checks read.
 */
final readonly class SeoContentText
{
    public function __construct(private MediaForLocale $localized) {}

    /**
     * @return array{title: string, description: string|null, slug: string|null, body: string, alts: list<string>}
     */
    public function for(Model $model, string $locale): array
    {
        if ($model instanceof LegalDocument) {
            return $this->legal($model, $locale);
        }

        $target = SeoTarget::of($model);
        $slug = Slug::query()->where($target->column, $target->value)->where('locale', $locale)->value('slug');

        return $this->withSlug($model, $locale, is_string($slug) ? $slug : null);
    }

    /**
     * The same texts when the caller has already read the address (the SEO report reads all addresses in one query).
     *
     * @return array{title: string, description: string|null, slug: string|null, body: string, alts: list<string>}
     */
    public function withSlug(Model $model, string $locale, ?string $slug): array
    {
        if ($model instanceof LegalDocument) {
            return $this->legal($model, $locale);
        }

        if ($model instanceof Page || $model instanceof Post) {
            $translation = $model->translation($locale);
            $summary = $translation?->getAttribute($model instanceof Page ? 'summary' : 'excerpt');
            $summary = is_string($summary) ? $summary : null;

            return ['title' => (string) $translation?->getAttribute('title'), 'description' => $summary, 'slug' => $slug, 'body' => trim($summary.' '.$this->blocks((array) ($translation?->getAttribute('content_blocks')['blocks'] ?? []))), 'alts' => []];
        }

        assert($model instanceof Product || $model instanceof Category);
        $description = $model->translated('description', $locale);
        $description = is_string($description) ? $description : null;

        $short = $model instanceof Product ? $model->translated('short_description', $locale) : null;

        // The preview falls back like the page does: the short text first, then the long one (SEO-11).
        return ['title' => (string) $model->translated('name', $locale), 'description' => is_string($short) && trim($short) !== '' ? $short : $description, 'slug' => $slug, 'body' => RichText::plain($description), 'alts' => $model instanceof Product ? $this->alts($model, $locale) : []];
    }

    /**
     * A legal text: its name, the description written for it and the address it has in this language.
     *
     * @return array{title: string, description: string|null, slug: string|null, body: string, alts: list<string>}
     */
    private function legal(LegalDocument $document, string $locale): array
    {
        $slug = config('legal.pages.'.$document->code_key.'.'.$locale);
        $description = (string) __('store.legal.descriptions.'.$document->code_key, [], $locale);

        return ['title' => (string) __('store.legal.documents.'.$document->code_key, [], $locale), 'description' => $description, 'slug' => is_string($slug) ? $slug : null, 'body' => $description, 'alts' => []];
    }

    /**
     * The alt texts an editor wrote for the product gallery; an image without one has no entry (the page then falls back to the name).
     *
     * @return list<string>
     */
    public function alts(Product $product, string $locale): array
    {
        $alts = [];

        foreach ($this->images($product, $locale) as $media) {
            $alt = $media instanceof LibraryMedia ? $media->localizedText('alt', $locale) : null;

            if ($alt !== null) {
                $alts[] = $alt;
            }
        }

        return $alts;
    }

    /**
     * The gallery images a page in this language shows.
     *
     * @return Collection<int, Media>
     */
    public function images(Product $product, string $locale): Collection
    {
        return $this->localized->ordered($product->getMedia('gallery'), $locale);
    }

    /**
     * @param  array<int, mixed>  $blocks
     */
    private function blocks(array $blocks): string
    {
        $parts = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            foreach ((array) ($block['rows'] ?? []) as $row) {
                $parts[] = implode(' ', array_filter((array) $row, is_string(...)));
            }

            foreach (['title', 'caption', 'text', 'question', 'answer'] as $key) {
                if (isset($block[$key]) && is_string($block[$key])) {
                    $parts[] = RichText::plain($block[$key]);
                }
            }

            foreach ((array) ($block['items'] ?? []) as $item) {
                $parts[] = is_array($item) ? implode(' ', array_filter($item, is_string(...))) : (is_string($item) ? $item : '');
            }
        }

        return trim(implode(' ', $parts));
    }
}

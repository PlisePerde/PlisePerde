<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Product;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;

/**
 * What a real product's search result would read with templates that are typed but not saved yet (CV-04).
 */
final readonly class SeoSettingsPreview
{
    public function __construct(private SeoMetaResolver $meta, private Locales $locales) {}

    /**
     * @param  array<int|string, mixed>  $titleTemplates  language => template
     * @param  array<int|string, mixed>  $byType  page type => template or language => template
     * @param  array<int|string, mixed>  $descriptions  language => default description
     * @return array{product: string, title: string, description: string}|null null without a published product
     */
    public function forProduct(array $titleTemplates, array $byType, array $descriptions): ?array
    {
        $product = Product::query()->where('status', 'published')->with('translations')->orderBy('id')->first();

        if (! $product instanceof Product) {
            return null;
        }

        $locale = $this->locales->default()->code;
        $name = (string) ($product->translated('name', $locale) ?? $product->public_id);
        $typed = $byType['product'] ?? null;
        $typed = is_array($typed) ? ($typed[$locale] ?? null) : $typed;
        $template = array_find([$typed, config('seo.title_templates.product'), $titleTemplates[$locale] ?? null], static fn (mixed $candidate): bool => is_string($candidate) && trim($candidate) !== '');
        $own = trim((string) preg_replace('/\s+/u', ' ', RichText::plain((string) $product->translated('short_description', $locale))));

        return [
            'product' => $name,
            'title' => $this->meta->filledTemplate(is_string($template) ? $template : '{title} | {brand}', $name, $locale),
            'description' => $own === '' ? (string) ($descriptions[$locale] ?? '') : WordLimit::of($own, SeoMetaResolver::DESCRIPTION_LIMIT),
        ];
    }
}

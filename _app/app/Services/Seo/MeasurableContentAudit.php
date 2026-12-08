<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use Illuminate\Database\Eloquent\Model;

/**
 * AI-27 (docs/07-seo-geo/ai-llm.md): product, category and guide texts state facts a reader or an AI engine can quote, such as a
 * size limit in mm, a production time in working days or a fabric weight. The audit counts the numbers that carry a unit
 * (`content_checks.measurable_units`) in the plain text of each published item per active language and lists the items below
 * `content_checks.measurable_minimum_facts`. Read only; it never changes content.
 */
final readonly class MeasurableContentAudit
{
    public function __construct(private Locales $locales, private SeoContentText $texts, private TurkishText $case) {}

    /**
     * @param  string|null  $onlyLocale  limits the audit to one language
     * @return list<array{type: string, id: int, locale: string, name: string, facts: int}> the items with too few measurable facts
     */
    public function findings(?string $onlyLocale = null): array
    {
        $minimum = config()->integer('content_checks.measurable_minimum_facts');
        $pattern = $this->pattern();
        $findings = [];

        foreach ($this->items() as [$type, $model]) {
            foreach ($this->locales->active() as $locale) {
                if ($onlyLocale !== null && $onlyLocale !== $locale->code) {
                    continue;
                }

                $text = $this->plainText($model, $locale->code);

                if ($text === null) {
                    continue;
                }

                $facts = $this->facts($text, $pattern);

                if ($facts < $minimum) {
                    $findings[] = ['type' => $type, 'id' => (int) $model->getKey(), 'locale' => $locale->code, 'name' => $this->name($model, $locale->code), 'facts' => $facts];
                }
            }
        }

        return $findings;
    }

    /**
     * How many numbers with a unit the text holds.
     */
    public function countFacts(string $text): int
    {
        return $this->facts($text, $this->pattern());
    }

    private function facts(string $text, string $pattern): int
    {
        return (int) preg_match_all($pattern, $this->case->lower($text));
    }

    private function pattern(): string
    {
        $units = array_map(static fn (mixed $unit): string => preg_quote((string) $unit, '/'), (array) config('content_checks.measurable_units'));
        usort($units, static fn (string $one, string $other): int => strlen($other) <=> strlen($one));

        return '/(?<![\p{L}\p{N}])\d+(?:[.,]\d+)?\s?(?:'.implode('|', $units).')(?![\p{L}\p{N}])/u';
    }

    /**
     * The words of the item in one language; null when the item has no text in it (the SEO report lists that as a missing translation).
     */
    private function plainText(Model $model, string $locale): ?string
    {
        if ($model instanceof Post && ! (bool) ($model->translation($locale)->is_ready ?? false)) {
            return null;
        }

        if (($model instanceof Product || $model instanceof Category) && ! $model->hasTranslation($locale)) {
            return null;
        }

        $text = $this->texts->for($model, $locale);

        return trim(RichText::plain($text['body'].' '.($text['description'] ?? '')));
    }

    private function name(Model $model, string $locale): string
    {
        $name = match (true) {
            $model instanceof Post => $model->translation($locale)?->getAttribute('title'),
            $model instanceof Product, $model instanceof Category => $model->translated('name', $locale),
            default => null,
        };

        return is_string($name) && $name !== '' ? $name : '#'.$model->getKey();
    }

    /**
     * @return list<array{string, Model}>
     */
    private function items(): array
    {
        $items = [];

        foreach (Product::query()->with('translations')->where('status', PublicationStatus::Published)->orderBy('id')->get() as $product) {
            $items[] = ['product', $product];
        }

        foreach (Category::query()->with('translations')->where('status', PublicationStatus::Published)->orderBy('id')->get() as $category) {
            $items[] = ['category', $category];
        }

        foreach (Post::query()->with('translations')->where('status', 'published')->orderBy('id')->get() as $post) {
            $items[] = ['post', $post];
        }

        return $items;
    }
}

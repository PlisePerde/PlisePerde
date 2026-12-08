<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\SeoMetadata;
use App\Models\Slug;
use App\Services\Legal\LegalPages;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether an address may be used as a canonical override (SEO-18): an absolute address of this shop, in the same language, that
 * answers 200 (the home page or published content) and is itself indexable and canonical. The same rule runs when the field is
 * saved and when the page is printed, so a target that later becomes `noindex` or unpublished silently falls back to self.
 */
final readonly class CanonicalTargets
{
    public function __construct(private GeneralSettings $general, private SeoSettings $seo, private Locales $locales, private ContentUrl $urls) {}

    public function isValid(string $url, string $locale, ?SeoTarget $self = null): bool
    {
        if (! in_array($locale, $this->seo->indexable_locales, true)) {
            return false;
        }

        $site = (array) parse_url(rtrim($this->general->site_url, '/'));
        $parts = parse_url($url);

        if (! is_array($parts) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user'])
            || ($parts['scheme'] ?? null) !== ($site['scheme'] ?? null) || strcasecmp((string) ($parts['host'] ?? ''), (string) ($site['host'] ?? '')) !== 0
            || ($parts['port'] ?? null) !== ($site['port'] ?? null)) {
            return false;
        }

        $path = (string) ($parts['path'] ?? '/');

        if (! str_ends_with($path, '/')) {
            return false;
        }

        $segments = array_values(array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== ''));
        $prefixed = $locale !== $this->locales->default()->code;

        if ($prefixed && array_shift($segments) !== $locale) {
            return false;
        }

        if ($segments === []) {
            return $this->urls->absolute('', $locale) === $url && ($self?->column === 'route_key' && $self->value === SeoTarget::ROUTE_HOME ? true : $this->routeIsIndexable(SeoTarget::ROUTE_HOME, $locale));
        }

        return count($segments) === 1 && $this->slugIsIndexable($segments[0], $locale, $self);
    }

    private function slugIsIndexable(string $slug, string $locale, ?SeoTarget $self): bool
    {
        /** @var array<string, array<string, string>> $legal */
        $legal = config('legal.pages');

        foreach ($legal as $code => $slugs) {
            if (($slugs[$locale] ?? null) === $slug) {
                return app(LegalPages::class)->find($code, $locale) !== null;
            }
        }

        $entry = Slug::query()->where('locale', $locale)->where('slug', $slug)->first();

        if (! $entry instanceof Slug) {
            return false;
        }

        $model = match (true) {
            $entry->product_id !== null => Product::query()->find($entry->product_id),
            $entry->category_id !== null => Category::query()->find($entry->category_id),
            $entry->page_id !== null => Page::query()->find($entry->page_id),
            $entry->post_id !== null => Post::query()->find($entry->post_id),
            default => null,
        };

        if (! $model instanceof Model || ! $this->published($model, $locale)) {
            return false;
        }

        $target = SeoTarget::of($model);
        // Pointing at yourself is harmless; pointing at a page that itself points elsewhere would build a chain.
        if ($self instanceof SeoTarget && $self->key() === $target->key()) {
            return true;
        }

        $row = SeoMetadata::query()->where($target->column, $target->value)->where('locale', $locale)->first();

        return ! $row instanceof SeoMetadata || ($row->robots_index && ($row->canonical_override === null || $row->canonical_override === ''));
    }

    private function routeIsIndexable(string $route, string $locale): bool
    {
        $row = SeoMetadata::query()->where('route_key', $route)->where('locale', $locale)->first();

        return ! $row instanceof SeoMetadata || $row->robots_index;
    }

    private function published(Model $model, string $locale): bool
    {
        return match (true) {
            $model instanceof Page, $model instanceof Post => $model->status === PublicationStatus::Published && (bool) ($model->translation($locale)->is_ready ?? false),
            $model instanceof Product, $model instanceof Category => $model->status === PublicationStatus::Published && $model->hasTranslation($locale),
            default => false,
        };
    }
}

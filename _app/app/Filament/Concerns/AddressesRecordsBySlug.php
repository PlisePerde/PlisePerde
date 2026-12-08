<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Models\Redirect;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\ValueObjects\SeoTarget;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Panel addresses of records that have a storefront address use the main-language slug (ADM-03, url-rules.md):
 * `/admin/product/beyaz-plise-perde/edit/`. A record without that slug keeps its public id, and a public id typed or
 * bookmarked still opens the record. Internal ids never appear.
 */
trait AddressesRecordsBySlug
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function getUrl(?string $name = null, array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        $record = $parameters['record'] ?? null;

        if ($record instanceof Model && ($slug = self::panelSlugOf($record)) !== null) {
            $parameters['record'] = $slug;
        }

        return parent::getUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
    }

    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        $record = parent::resolveRecordRouteBinding($key, $modifyQuery);

        if ($record instanceof Model) {
            return $record;
        }

        $column = SeoTarget::of(app(static::getModel())->forceFill(['id' => 0]))->column;
        $locale = app(Locales::class)->default()->code;
        $id = Slug::query()->where('locale', $locale)->where('slug', (string) $key)->value($column) ?? self::formerSlugTarget((string) $key, $locale, $column);

        if ($id === null) {
            return null;
        }

        $query = static::getRecordRouteBindingEloquentQuery();
        $query = $modifyQuery instanceof Closure ? ($modifyQuery($query) ?? $query) : $query;

        return $query->whereKey($id)->first();
    }

    /**
     * A bookmarked panel address keeps working after the slug changed: the storefront redirect the change left behind names the new slug.
     */
    private static function formerSlugTarget(string $key, string $locale, string $column): mixed
    {
        $target = Redirect::query()->where('source_path', '/'.$key.'/')->where('reason', 'slug_changed')->whereNotNull('target_path')->value('target_path');
        $slug = is_string($target) ? trim($target, '/') : '';

        return $slug === '' || str_contains($slug, '/') ? null : Slug::query()->where('locale', $locale)->where('slug', $slug)->value($column);
    }

    private static function panelSlugOf(Model $record): ?string
    {
        // Lists eager load `panelSlugs`, so building one address per row costs no query per row.
        $locale = app(Locales::class)->default()->code;
        $slug = $record->relationLoaded('panelSlugs')
            ? $record->getRelation('panelSlugs')->firstWhere('locale', $locale)?->slug
            : Slug::query()->where('locale', $locale)->where(SeoTarget::of($record)->column, $record->getKey())->value('slug');

        return is_string($slug) && $slug !== '' ? $slug : null;
    }
}

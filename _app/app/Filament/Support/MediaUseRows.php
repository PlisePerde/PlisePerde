<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Resources\Banners\BannerResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Videos\VideoResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Where a file is used, in words: the kind, the record's name, the field and the way to its edit screen, without row ids
 * (CB-03).
 */
final class MediaUseRows
{
    private const array RESOURCES = [
        'Product' => ProductResource::class, 'Category' => CategoryResource::class, 'Page' => PageResource::class,
        'Post' => PostResource::class, 'Banner' => BannerResource::class, 'Video' => VideoResource::class,
    ];

    /**
     * @param  list<array{type: string, id: int, field: string}>  $uses
     * @return list<array{place: string, url: string|null}>
     */
    public static function of(array $uses): array
    {
        return array_map(static function (array $use): array {
            $resource = self::RESOURCES[$use['type']] ?? null;
            $record = $resource === null ? null : $resource::getModel()::query()->find($use['id']);
            $url = $resource !== null && $record !== null && $resource::hasPage('edit') && $resource::canEdit($record) ? $resource::getUrl('edit', ['record' => $record]) : null;
            $parts = array_filter([self::translated('types', Str::snake($use['type'])), $record instanceof Model ? self::nameOf($record) : null, self::fieldName($use['field'])]);

            return ['place' => implode(' · ', $parts), 'url' => $url];
        }, $uses);
    }

    private static function nameOf(Model $record): ?string
    {
        foreach (['title', 'name'] as $attribute) {
            $translated = method_exists($record, 'translations') ? $record->getRelationValue('translations')?->first()?->getAttribute($attribute) : null;
            $value = $translated ?? $record->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * "blocks.tr" is the content blocks of one language.
     */
    private static function fieldName(string $field): string
    {
        [$name, $locale] = array_pad(explode('.', $field, 2), 2, null);

        return self::translated('fields', (string) $name).($locale === null ? '' : ' ('.$locale.')');
    }

    private static function translated(string $group, string $key): string
    {
        $path = 'order_ops.media.'.$group.'.'.$key;

        return trans()->has($path) ? (string) __($path) : (string) __('order_ops.media.'.$group.'.other');
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Resources\Banners\BannerResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Products\ProductResource;
use App\Services\Cache\RequestMemo;

/**
 * The edit screen of whatever holds a reported address, for those who may edit it (BL-04).
 */
final class AddressHolderLink
{
    private const array RESOURCES = [
        'banner' => BannerResource::class, 'menu' => MenuResource::class, 'page' => PageResource::class,
        'post' => PostResource::class, 'product' => ProductResource::class, 'category' => CategoryResource::class,
    ];

    public static function url(?string $type, ?int $id): ?string
    {
        $resource = $type === null ? null : (self::RESOURCES[$type] ?? null);

        if ($resource === null || $id === null) {
            return null;
        }

        // A row asks twice (shown? and where to?), and a holder with several addresses has several rows.
        return app(RequestMemo::class)->remember('address-holder:'.$type.':'.$id, static function () use ($resource, $id): ?string {
            $record = $resource::getModel()::query()->find($id);

            return $record !== null && $resource::hasPage('edit') && $resource::canEdit($record) ? $resource::getUrl('edit', ['record' => $record]) : null;
        });
    }
}

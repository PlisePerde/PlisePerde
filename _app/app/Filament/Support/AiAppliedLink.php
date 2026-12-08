<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Products\ProductResource;

/**
 * The edit screen of what an applied text went into, read from the applier's "type:public_id" answer (BM-02).
 */
final class AiAppliedLink
{
    private const array RESOURCES = ['product' => ProductResource::class, 'category' => CategoryResource::class, 'post' => PostResource::class, 'page' => PageResource::class];

    public static function url(string $appliedTo): ?string
    {
        [$type, $publicId] = array_pad(explode(':', $appliedTo, 2), 2, '');
        $resource = self::RESOURCES[$type] ?? null;

        if ($resource === null) {
            return null;
        }

        $record = $resource::getModel()::query()->whereRaw('public_id = ?', [$publicId])->first();

        return $record !== null && $resource::canEdit($record) ? $resource::getUrl('edit', ['record' => $record]) : null;
    }
}

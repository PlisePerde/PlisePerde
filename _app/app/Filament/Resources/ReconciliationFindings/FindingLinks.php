<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReconciliationFindings;

use App\Filament\Resources\Holidays\HolidayResource;
use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\Material;
use App\Models\Order;
use App\Models\PurchaseOrder;

/**
 * The screen of what a finding is about, when this person may open it (DF-02).
 */
final class FindingLinks
{
    private const array RECORDS = [
        'order' => [OrderResource::class, Order::class, 'public_id', 'view'],
        'purchase' => [PurchaseOrderResource::class, PurchaseOrder::class, 'public_id', 'view'],
        'material' => [MaterialResource::class, Material::class, 'id', 'edit'],
    ];

    public static function url(?string $target, ?string $key): ?string
    {
        if ($target === 'holiday') {
            return HolidayResource::canViewAny() ? HolidayResource::getUrl('index') : null;
        }

        if ($target === null || $key === null || ! isset(self::RECORDS[$target])) {
            return null;
        }

        [$resource, $model, $column, $page] = self::RECORDS[$target];
        $record = $model::query()->where($column, $key)->first();
        $allowed = $record !== null && ($page === 'view' ? $resource::canView($record) : $resource::canEdit($record));

        return $allowed ? $resource::getUrl($page, ['record' => $record]) : null;
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\WarrantyPolicies\Pages;

use App\Filament\Resources\WarrantyPolicies\WarrantyPolicyResource;
use App\Services\Warranty\UncoveredProducts;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListWarrantyPolicies extends ListRecords
{
    #[\Override]
    protected static string $resource = WarrantyPolicyResource::class;

    #[\Override]
    public function getSubheading(): ?string
    {
        return WarrantyPolicyResource::minimumIsMissing() ? (string) __('warranty_minimum.body') : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uncovered')->label(__('order_ops.warranty.uncovered'))->color('gray')->icon(Heroicon::OutlinedExclamationTriangle)
                ->badge(static fn (): ?int => app(UncoveredProducts::class)->query()->count() ?: null)
                ->url(static fn (): string => WarrantyPolicyResource::getUrl('uncovered')),
            CreateAction::make(),
        ];
    }
}

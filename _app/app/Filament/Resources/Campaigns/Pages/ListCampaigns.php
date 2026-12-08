<?php

declare(strict_types=1);

namespace App\Filament\Resources\Campaigns\Pages;

use App\Filament\Pages\CampaignReport;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Filament\Resources\Campaigns\CampaignTrialAction;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListCampaigns extends ListRecords
{
    #[\Override]
    protected static string $resource = CampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            CampaignTrialAction::make(),
            Action::make('report')->label(__('order_ops.campaign.report'))->color('gray')->visible(static fn (): bool => CampaignReport::canAccess())->url(static fn (): string => CampaignReport::getUrl()),
        ];
    }
}

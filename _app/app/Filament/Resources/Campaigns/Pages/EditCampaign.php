<?php

declare(strict_types=1);

namespace App\Filament\Resources\Campaigns\Pages;

use App\Filament\Resources\Campaigns\CampaignResource;
use App\Filament\Resources\Coupons\PromotionFormData;
use App\Filament\Resources\Coupons\PromotionPageSaving;
use App\Models\Promotion;
use Filament\Resources\Pages\EditRecord;

final class EditCampaign extends EditRecord
{
    use PromotionPageSaving;

    #[\Override]
    protected static string $resource = CampaignResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        assert($record instanceof Promotion);

        return array_merge($data, PromotionFormData::fromRecord($record));
    }
}

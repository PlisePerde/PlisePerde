<?php

declare(strict_types=1);

namespace App\Filament\Resources\Campaigns\Pages;

use App\Enums\PromotionKind;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Filament\Resources\Coupons\PromotionFormData;
use App\Models\Promotion;
use App\Services\Promotions\PromotionWriter;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class CreateCampaign extends CreateRecord
{
    #[\Override]
    protected static string $resource = CampaignResource::class;

    /**
     * An automatic campaign has no code: it applies to every cart that qualifies (docs/03-domain/campaigns.md).
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(PromotionWriter::class)->create(PromotionKind::Automatic, PromotionFormData::toDraft($data), Auth::user());
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if ($record instanceof Promotion && $record->ends_at === null) {
            Notification::make()->warning()->title(__('campaigns.endless_title'))->body(__('campaigns.endless_body'))->persistent()->send();
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Exceptions\Promotions\PromotionConflictException;
use App\Models\Promotion;
use App\Services\Promotions\PromotionWriter;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * The saving rules the coupon and campaign pages share: the optimistic lock refuses an edit of a changed record, and a promotion
 * without an end date is pointed out (KMP-24).
 */
trait PromotionPageSaving
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Promotion
    {
        assert($record instanceof Promotion);

        try {
            return app(PromotionWriter::class)->update($record, PromotionFormData::toDraft($data), (int) ($data['version'] ?? 0), Auth::user());
        } catch (PromotionConflictException) {
            Notification::make()->danger()->title(__('campaigns.conflict_title'))->body(__('campaigns.conflict_body'))->persistent()->send();
            $this->halt();
        }

        return $record;
    }

    protected function afterSave(): void
    {
        $this->warnWhenEndless();
        $this->data['version'] = $this->getRecord()->getAttribute('version');
    }

    private function warnWhenEndless(): void
    {
        if ($this->getRecord()->getAttribute('ends_at') === null) {
            Notification::make()->warning()->title(__('campaigns.endless_title'))->body(__('campaigns.endless_body'))->persistent()->send();
        }
    }
}

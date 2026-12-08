<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Enums\PromotionStatus;
use App\Models\Promotion;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The pause / activate switch of a coupon or campaign: a running one is paused, a paused or draft one starts. An ended one stays
 * ended.
 */
final readonly class PromotionStatusSwitch
{
    public function __construct(private AuditLogger $audit) {}

    public function maySwitch(Promotion $promotion): bool
    {
        return in_array(PromotionStatus::tryFrom($promotion->status), [PromotionStatus::Draft, PromotionStatus::Active, PromotionStatus::Paused], true);
    }

    public function isRunning(Promotion $promotion): bool
    {
        return $promotion->status === PromotionStatus::Active->value;
    }

    /**
     * @throws LogicException when the promotion's stored state allows no switch
     */
    public function toggle(Promotion $promotion, User $actor): void
    {
        $from = DB::transaction(function () use ($promotion): string {
            $current = Promotion::query()->lockForUpdate()->findOrFail($promotion->id);

            if (! $this->maySwitch($current)) {
                throw new LogicException('A '.$current->status.' promotion cannot be paused or activated.');
            }

            $from = $current->status;
            $current->forceFill([
                'status' => ($this->isRunning($current) ? PromotionStatus::Paused : PromotionStatus::Active)->value,
                'version' => $current->version + 1,
            ])->save();
            $promotion->setRawAttributes($current->getAttributes(), true);

            return $from;
        });

        $this->audit->record('promotion', 'status_changed', 'Promotion status changed', ['from' => $from, 'to' => $promotion->status], $promotion, $actor);
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use App\Models\Promotion;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Builder;

/**
 * What a coupon or campaign is right now, worked out from its stored switch and its window (KMP-02, marketing.md `promotions`):
 * a running switch is "scheduled" before the start, "running" inside the window and "ended" after it.
 */
enum PromotionDisplayStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Draft = 'draft';
    case Paused = 'paused';
    case Scheduled = 'scheduled';
    case Running = 'running';
    case Ended = 'ended';

    public static function labelGroup(): string
    {
        return 'campaigns.display_statuses';
    }

    public static function of(Promotion $promotion): self
    {
        return match (true) {
            $promotion->status === PromotionStatus::Ended->value, $promotion->ends_at !== null && $promotion->ends_at->lessThanOrEqualTo(now()) => self::Ended,
            $promotion->status === PromotionStatus::Draft->value => self::Draft,
            $promotion->status === PromotionStatus::Paused->value => self::Paused,
            $promotion->starts_at !== null && $promotion->starts_at->greaterThan(now()) => self::Scheduled,
            default => self::Running,
        };
    }

    /**
     * The same rule as {@see of()} as a query filter.
     *
     * @param  Builder<Promotion>  $query
     * @return Builder<Promotion>
     */
    public function constrain(Builder $query): Builder
    {
        $now = now()->toDateTimeString();

        if ($this === self::Ended) {
            return $query->whereRaw('(status = ? or (ends_at is not null and ends_at <= ?))', [PromotionStatus::Ended->value, $now]);
        }

        $open = $query->whereRaw('(ends_at is null or ends_at > ?)', [$now]);

        return match ($this) {
            self::Draft => $open->where('status', PromotionStatus::Draft->value),
            self::Paused => $open->where('status', PromotionStatus::Paused->value),
            self::Scheduled => $open->where('status', PromotionStatus::Active->value)->where('starts_at', '>', $now),
            default => $open->where('status', PromotionStatus::Active->value)->whereRaw('(starts_at is null or starts_at <= ?)', [$now]),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Running => 'success',
            self::Scheduled => 'info',
            self::Paused => 'warning',
            self::Draft, self::Ended => 'gray',
        };
    }
}

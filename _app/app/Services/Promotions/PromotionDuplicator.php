<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Enums\PromotionStatus;
use App\Models\Promotion;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * A campaign copied as a draft: its rules, titles, amounts, targets, tiers and audience, without dates, use count or codes (BE-04).
 */
final readonly class PromotionDuplicator
{
    private const array CHILD_TABLES = ['promotion_translations', 'promotion_amounts', 'promotion_targets', 'promotion_tiers', 'promotion_eligibilities'];

    public function __construct(private AuditLogger $audit) {}

    public function duplicate(Promotion $source, ?Authenticatable $actor): Promotion
    {
        return DB::transaction(function () use ($source, $actor): Promotion {
            $copy = $source->replicate(['public_id', 'usage_count', 'starts_at', 'ends_at', 'status', 'version', 'offer_id']);
            $copy->forceFill(['status' => PromotionStatus::Draft->value, 'usage_count' => 0, 'version' => 1, 'title' => $source->title === null ? null : (string) __('order_ops.campaign.copy_of', ['title' => $source->title])]);
            $copy->save();

            foreach (self::CHILD_TABLES as $table) {
                foreach (DB::table($table)->where('promotion_id', $source->id)->orderBy('id')->get() as $row) {
                    $values = (array) $row;
                    unset($values['id']);
                    DB::table($table)->insert(['promotion_id' => $copy->id] + $values);
                }
            }

            $this->audit->record('marketing', 'promotion_duplicated', 'Promotion duplicated', ['source' => $source->public_id], $copy, $actor);

            return $copy;
        });
    }
}

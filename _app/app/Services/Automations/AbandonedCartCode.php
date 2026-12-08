<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Data\Automations\RecoveryCode;
use App\Enums\PromotionKind;
use App\Enums\PromotionStatus;
use App\Settings\AutomationSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * The optional one-time discount code of the abandoned-cart series (ADR-0074). It is an ordinary `code` promotion with a single use, made
 * for one abandoned checkout and valid for `abandoned_cart_code_valid_hours`; the checkout row points at it through
 * `recovery_promotion_code_id`. A code that has run out is never replaced, so one checkout can never collect several codes. The code is
 * closed as soon as the cart becomes an order or the series ends.
 */
final readonly class AbandonedCartCode
{
    private const int RANDOM_LENGTH = 8;

    private const int ATTEMPTS = 5;

    public function __construct(private AutomationSettings $settings) {}

    /**
     * The code that belongs in the message of this step, or null when codes are off, the step is too early or the code has run out.
     */
    public function forStep(stdClass $checkout, int $step, CarbonImmutable $now): ?RecoveryCode
    {
        if (! $this->settings->abandoned_cart_code_enabled || $step < max(1, $this->settings->abandoned_cart_code_from_step)) {
            return null;
        }

        if ($checkout->recovery_promotion_code_id !== null) {
            return $this->existing((int) $checkout->recovery_promotion_code_id, $now);
        }

        return $this->issue((int) $checkout->id, $now);
    }

    /**
     * Closes the unused code of a cart that became an order or whose series ended. A code already used up is left as it is.
     */
    public function close(int $cartId): void
    {
        $codeId = DB::table('abandoned_checkouts')->where('cart_id', $cartId)->value('recovery_promotion_code_id');

        if ($codeId === null) {
            return;
        }

        $promotionId = DB::table('promotion_codes')->where('id', $codeId)->value('promotion_id');
        DB::table('promotion_codes')->where('id', $codeId)->update(['is_active' => false]);
        DB::table('promotions')->where('id', $promotionId)->where('status', 'active')->update(['status' => 'ended', 'updated_at' => now()]);
    }

    private function existing(int $codeId, CarbonImmutable $now): ?RecoveryCode
    {
        $row = DB::table('promotion_codes as c')->join('promotions as p', 'p.id', '=', 'c.promotion_id')->where('c.id', $codeId)
            ->first(['c.code_key', 'c.is_active', 'p.status', 'p.ends_at', 'p.usage_count', 'p.usage_limit', 'p.discount_type', 'p.discount_bp', 'p.fixed_amount_minor']);

        if (! $row instanceof stdClass || ! $row->is_active || $row->status !== PromotionStatus::Active->value || (int) $row->usage_count >= (int) $row->usage_limit) {
            return null;
        }

        $endsAt = CarbonImmutable::parse((string) $row->ends_at, 'UTC');

        return $endsAt->greaterThan($now) ? $this->describe((string) $row->code_key, $row, $endsAt) : null;
    }

    private function issue(int $checkoutId, CarbonImmutable $now): RecoveryCode
    {
        $endsAt = $now->addHours(max(1, $this->settings->abandoned_cart_code_valid_hours));
        $percent = $this->settings->abandoned_cart_code_type === 'percent';
        $promotion = [
            'kind' => PromotionKind::Code->value, 'title' => config()->string('automations.abandoned_cart_promotion_title').' '.$checkoutId, 'discount_type' => $percent ? 'percent' : 'fixed_amount',
            'discount_bp' => $percent ? $this->settings->abandoned_cart_code_percent_basis_points : null,
            'fixed_amount_minor' => $percent ? null : $this->settings->abandoned_cart_code_fixed_minor,
            'is_combinable' => false, 'usage_limit' => 1, 'per_customer_limit' => 1, 'usage_count' => 0,
            'starts_at' => $now, 'ends_at' => $endsAt, 'status' => 'active', 'version' => 1,
        ];

        for ($attempt = 1; ; $attempt++) {
            $key = config()->string('automations.abandoned_cart_code_prefix').Str::upper(Str::random(self::RANDOM_LENGTH));

            try {
                $row = DB::transaction(function () use ($promotion, $key, $checkoutId, $now): stdClass {
                    $promotionId = DB::table('promotions')->insertGetId($promotion + ['public_id' => (string) Str::ulid(), 'created_at' => $now, 'updated_at' => $now]);
                    $codeId = DB::table('promotion_codes')->insertGetId(['promotion_id' => $promotionId, 'code_key' => $key, 'is_active' => true, 'created_at' => $now]);
                    DB::table('abandoned_checkouts')->where('id', $checkoutId)->update(['recovery_promotion_code_id' => $codeId, 'updated_at' => $now]);

                    return (object) ['discount_type' => $promotion['discount_type'], 'discount_bp' => $promotion['discount_bp'], 'fixed_amount_minor' => $promotion['fixed_amount_minor']];
                });
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= self::ATTEMPTS) {
                    throw $exception;
                }

                continue;
            }

            return $this->describe($key, $row, $endsAt);
        }
    }

    private function describe(string $code, stdClass $promotion, CarbonImmutable $endsAt): RecoveryCode
    {
        return new RecoveryCode($code, $endsAt, $promotion->discount_type === 'percent' ? 'percent' : 'fixed_amount', (int) ($promotion->discount_type === 'percent' ? $promotion->discount_bp : $promotion->fixed_amount_minor));
    }
}

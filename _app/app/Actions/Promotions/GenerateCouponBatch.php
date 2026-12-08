<?php

declare(strict_types=1);

namespace App\Actions\Promotions;

use App\Enums\PromotionKind;
use App\Models\Promotion;
use App\Services\Audit\AuditLogger;
use App\Services\Promotions\CouponCodeGenerator;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Adds a batch of random codes to an existing coupon (KMP-30). All codes share the coupon's discount and limits; with `$singleUse`
 * each code can be redeemed once, which is how codes are handed out one per person. The batch is all or nothing.
 */
final readonly class GenerateCouponBatch
{
    private const int ATTEMPTS = 5;

    public function __construct(private CouponCodeGenerator $generator, private AuditLogger $audit) {}

    /**
     * @return list<string> the new codes, in creation order
     *
     * @throws InvalidArgumentException
     */
    public function handle(Promotion $promotion, string $prefix, int $quantity, bool $singleUse, ?Authenticatable $actor = null): array
    {
        if ($promotion->kind !== PromotionKind::Code->value) {
            throw new InvalidArgumentException('Codes can only be added to a coupon.');
        }

        if ($quantity < 1 || $quantity > config()->integer('coupons.batch.max_quantity')) {
            throw new InvalidArgumentException('The quantity is outside the allowed range.');
        }

        $prefix = $this->generator->prefix($prefix);
        $batchKey = Str::lower((string) Str::ulid());

        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($promotion, $prefix, $quantity, $singleUse, $batchKey, $actor): array {
                    $codes = $this->freshCodes($prefix, $quantity);
                    $now = now();

                    foreach (array_chunk($codes, 200) as $chunk) {
                        DB::table('promotion_codes')->insert(array_map(static fn (string $code): array => [
                            'promotion_id' => $promotion->id, 'code_key' => $code, 'is_active' => true,
                            'usage_limit' => $singleUse ? 1 : null, 'usage_count' => 0, 'batch_key' => $batchKey, 'created_at' => $now,
                        ], $chunk));
                    }

                    $this->audit->record('promotion', 'codes_generated', 'Coupon codes generated', ['prefix' => $prefix, 'quantity' => $quantity, 'single_use' => $singleUse, 'batch_key' => $batchKey], $promotion, $actor);

                    return $codes;
                });
            } catch (UniqueConstraintViolationException $exception) {
                // Another writer took one of the random codes between the check and the insert; a new batch is drawn.
                if ($attempt >= self::ATTEMPTS) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    private function freshCodes(string $prefix, int $quantity): array
    {
        $codes = [];

        while (count($codes) < $quantity) {
            $candidates = [];

            while (count($codes) + count($candidates) < $quantity) {
                $candidates[$this->generator->make($prefix)] = true;
            }

            $candidates = array_keys($candidates);
            $taken = DB::table('promotion_codes')->whereIn('code_key', $candidates)->pluck('code_key')->all();
            $codes = array_values(array_unique([...$codes, ...array_diff($candidates, $taken)]));
        }

        return $codes;
    }
}

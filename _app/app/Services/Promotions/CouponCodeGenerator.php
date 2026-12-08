<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use InvalidArgumentException;

/**
 * Random coupon codes such as `KAMPANYA-7K2M9QX4` (KMP-30): prefix, dash and a random part that never holds 0, O, 1 or I.
 */
final readonly class CouponCodeGenerator
{
    public function __construct(private CouponService $coupons) {}

    /**
     * The prefix as it is stored: trimmed, ASCII upper case, and checked against the allowed shape.
     *
     * @throws InvalidArgumentException
     */
    public function prefix(string $prefix): string
    {
        $normalised = $this->coupons->normalize($prefix);

        if (preg_match(config()->string('coupons.batch.prefix_pattern'), $normalised) !== 1) {
            throw new InvalidArgumentException('The coupon prefix must start with A-Z or 0-9 and hold only A-Z, 0-9 and "-".');
        }

        return $normalised;
    }

    public function make(string $prefix): string
    {
        $alphabet = config()->string('coupons.batch.alphabet');
        $last = strlen($alphabet) - 1;
        $random = '';

        for ($position = 0; $position < config()->integer('coupons.batch.random_length'); $position++) {
            $random .= $alphabet[random_int(0, $last)];
        }

        return $this->prefix($prefix).'-'.$random;
    }
}

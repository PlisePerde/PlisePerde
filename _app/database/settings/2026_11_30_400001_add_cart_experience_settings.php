<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * What the cart offers besides its lines: copying a line to another size, naming the window of a line, entering a coupon and
 * confirming the measurements before the order. The confirmation starts switched off: its wording needs a legal check.
 */
return new class extends SettingsMigration
{
    private const array DEFAULTS = [
        'cart.line_copy_enabled' => true,
        'cart.room_names_enabled' => true,
        'cart.room_suggestions' => [],
        'cart.coupon_in_cart_enabled' => true,
        'cart.measure_confirmation_enabled' => false,
        'cart.measure_confirmation_text' => [],
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            $this->migrator->add($key, $value);
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            $this->migrator->delete($key);
        }
    }
};

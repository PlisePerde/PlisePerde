<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The product page carries the wizard's step buttons (Back, Next, Edit on every step), the clear button and the facts row: its HTML
 * budget grows from 150 to 160 KB (CRW-14). A budget the shop owner changed is left as it is.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->move(150, 160);
    }

    public function down(): void
    {
        $this->move(160, 150);
    }

    private function move(int $from, int $to): void
    {
        $this->migrator->update('seo.html_budget_kilobytes', static function (mixed $stored) use ($from, $to): array {
            $budgets = (array) $stored;

            return ($budgets['product'] ?? null) === $from ? [...$budgets, 'product' => $to] : $budgets;
        });
    }
};

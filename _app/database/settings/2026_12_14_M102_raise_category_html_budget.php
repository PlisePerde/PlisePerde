<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Sixteen cards to a listing page instead of twelve (ADR-0761): the category page's HTML budget grows with them. A budget the shop
 * owner changed is left as it is.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->move(200, 240);
    }

    public function down(): void
    {
        $this->move(240, 200);
    }

    private function move(int $from, int $to): void
    {
        $this->migrator->update('seo.html_budget_kilobytes', static function (mixed $stored) use ($from, $to): array {
            $budgets = (array) $stored;

            return ($budgets['category'] ?? null) === $from ? [...$budgets, 'category' => $to] : $budgets;
        });
    }
};

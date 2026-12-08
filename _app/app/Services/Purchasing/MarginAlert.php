<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Contracts\AdminLinks;
use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\User;
use App\Services\Localization\ScaledDecimal;
use App\Services\Localization\ShopClock;
use App\Services\Reports\MarginReport;
use App\Settings\PurchasingSettings;

/**
 * "Supplier price changed, check the margin" (docs/03-domain/purchasing.md SAT-34, ADR 0132). Only a price INCREASE can lower a margin,
 * so only an increase is checked: the gross margin of the last `purchasing.margin_alert_window_days` days is recomputed with the
 * new price list and, when it is below `purchasing.margin_alert_basis_points`, everyone who may see costs gets one in-app notice.
 */
final readonly class MarginAlert
{
    public function __construct(private MarginReport $report, private PurchasingSettings $settings, private ShopClock $clock) {}

    /**
     * @param  array{unit_price_minor: int, price_unit_qty: int}|null  $before  null for a new price
     * @param  array{unit_price_minor: int, price_unit_qty: int}  $after
     * @return int number of users notified
     */
    public function afterPriceChange(?array $before, array $after): int
    {
        if (! $this->isIncrease($before, $after)) {
            return 0;
        }

        // The report takes shop calendar days; the UTC date is a day behind between local and UTC midnight.
        $today = $this->clock->now();
        $result = $this->report->between($today->subDays($this->settings->margin_alert_window_days), $today, priceListOnly: true);
        $margin = $result['margin_basis_points'];

        if ($margin === null || $margin >= $this->settings->margin_alert_basis_points) {
            return 0;
        }

        $sent = 0;

        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get()->filter(static fn (User $user): bool => $user->can('view_costs') && $user->can('ViewAny:MarginReport')) as $user) {
            app(StaffInbox::class)->deliver($user, new StaffNotice(
                (string) __('admin.suggestions.margin_alert', ['margin' => $this->percent($margin), 'floor' => $this->percent($this->settings->margin_alert_basis_points)], config()->string('app.locale')),
                StaffNoticeLevel::Warning,
                actionLabel: (string) __('admin.suggestions.margin_open', [], config()->string('app.locale')),
                actionUrl: app(AdminLinks::class)->marginReport(),
            ));
            $sent++;
        }

        return $sent;
    }

    /**
     * Compares the two prices as fractions (price / quantity) without division.
     *
     * @param  array{unit_price_minor: int, price_unit_qty: int}|null  $before
     * @param  array{unit_price_minor: int, price_unit_qty: int}  $after
     */
    private function isIncrease(?array $before, array $after): bool
    {
        return $before === null || $after['unit_price_minor'] * $before['price_unit_qty'] > $before['unit_price_minor'] * $after['price_unit_qty'];
    }

    /**
     * Basis points as a percentage with one decimal ("12,5"), half up, integer maths only.
     */
    private function percent(int $basisPoints): string
    {
        return ScaledDecimal::format(ScaledDecimal::ratio($basisPoints, 100, 1), 1, ',', keepZeros: true);
    }
}

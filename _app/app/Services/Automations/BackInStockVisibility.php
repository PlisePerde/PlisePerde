<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Settings\AppearanceSettings;
use App\Settings\AutomationSettings;

/**
 * The two layers of the "notify me when back" switch (OTM-26, OTM-27): `automations.back_in_stock_enabled` turns the feature on,
 * `appearance.back_in_stock_visibility` decides per place whether its button shows. A place that is not listed there is open
 * (ADR-0060), so switching the automation on is enough to get a working button everywhere.
 */
final readonly class BackInStockVisibility
{
    public const array AREAS = ['product_slider', 'product_card', 'category', 'search'];

    public function __construct(private AppearanceSettings $appearance, private AutomationSettings $automation) {}

    public function isVisible(string $area): bool
    {
        return $this->automation->back_in_stock_enabled === true && ! in_array($area, $this->hiddenAreas(), true);
    }

    /**
     * Places whose button is switched off although the automation is on: the admin warning of OTM-26 lists them.
     *
     * @return list<string>
     */
    public function hiddenAreas(): array
    {
        $configured = $this->appearance->back_in_stock_visibility ?? [];

        return array_values(array_filter(self::AREAS, static fn (string $area): bool => ($configured[$area] ?? true) === false));
    }

    /**
     * @return list<string> the hidden places when the automation is on and at least one place is closed, otherwise empty
     */
    public function mismatch(): array
    {
        return $this->automation->back_in_stock_enabled === true ? $this->hiddenAreas() : [];
    }
}

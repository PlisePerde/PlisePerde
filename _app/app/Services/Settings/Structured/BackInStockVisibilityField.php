<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Services\Automations\BackInStockVisibility;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;

/**
 * `appearance.back_in_stock_visibility`: place => bool; a place that is not listed is open, only `false` closes it (ADR-0060).
 */
final readonly class BackInStockVisibilityField implements StructuredField
{
    public function component(string $key, string $label): Fieldset
    {
        $toggles = array_map(static fn (string $area): Toggle => Toggle::make($key.'.'.$area)->label(__('admin_automation.areas.'.$area)), BackInStockVisibility::AREAS);

        return Fieldset::make($label)->contained(false)->columnSpanFull()->columns(['default' => 1, 'lg' => 3])->schema($toggles);
    }

    public function toState(array $value): array
    {
        $state = [];

        foreach (BackInStockVisibility::AREAS as $area) {
            $state[$area] = ($value[$area] ?? true) !== false;
        }

        return $state;
    }

    public function fromState(array $state, array $stored): array
    {
        $closed = [];

        foreach (BackInStockVisibility::AREAS as $area) {
            if (($state[$area] ?? true) === false) {
                $closed[$area] = false;
            }
        }

        return $closed;
    }
}

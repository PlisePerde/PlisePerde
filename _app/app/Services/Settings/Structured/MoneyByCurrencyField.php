<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Filament\Schemas\MinorUnitInput;
use App\Models\Currency;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;

/**
 * A map of currency code to amount in minor units (SET-16): one row per currency, the amount typed with two decimals.
 */
final class MoneyByCurrencyField implements StructuredField
{
    public function component(string $key, string $label): Repeater
    {
        return Repeater::make($key)->label($label)->columnSpanFull()->columns(2)->defaultItems(0)->reorderable(false)->addActionLabel(__('settings_form.money_map.add'))->schema([
            Select::make('currency')->label(__('settings_form.money_map.currency'))->required()->distinct()
                ->options(static fn (?string $state): array => self::currencies($state)),
            MinorUnitInput::make('amount')->label(__('settings_form.money_map.amount'))->required(),
        ]);
    }

    public function toState(array $value): array
    {
        $rows = [];

        foreach ($value as $currency => $amount) {
            $rows[] = ['currency' => (string) $currency, 'amount' => (int) $amount];
        }

        return $rows;
    }

    public function fromState(array $state, array $stored): array
    {
        $map = [];

        foreach (array_filter($state, is_array(...)) as $row) {
            $currency = (string) ($row['currency'] ?? '');

            if ($currency !== '') {
                $map[$currency] = (int) ($row['amount'] ?? 0);
            }
        }

        return $map;
    }

    /**
     * The active currencies, plus the one already stored so an old row stays readable.
     *
     * @return array<string, string>
     */
    private static function currencies(?string $current): array
    {
        $options = Currency::query()->where('is_active', true)->orderBy('code')->pluck('code', 'code')->all();

        return $current === null || $current === '' ? $options : [...$options, $current => $current];
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Services\Catalog\Listing\CategoryFilterPlan;
use App\Services\Regions\BaseCurrency;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;

/**
 * `appearance.listing_filters`: the general filter setup of category listings, a list of {key, open, visible} in the order the
 * storefront draws them (LST-19, spec 096). Staff add, remove, reorder, hide and fold groups here.
 */
final readonly class ListingFiltersField implements StructuredField
{
    public function component(string $key, string $label): Repeater
    {
        $options = self::options();

        return Repeater::make($key)
            ->label($label)
            ->columnSpanFull()
            ->columns(3)
            ->reorderable()
            ->reorderableWithButtons()
            ->defaultItems(0)
            ->addActionLabel(__('settings_form.listing_filters.add'))
            ->itemLabel(static fn (array $state): ?string => $options[(string) ($state['key'] ?? '')] ?? null)
            ->schema([
                Select::make('key')
                    ->label(__('settings_form.listing_filters.group'))
                    ->options($options)
                    ->required()
                    ->live()
                    ->distinct()
                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                Toggle::make('visible')->label(__('settings_form.listing_filters.visible'))->default(true),
                Toggle::make('open')->label(__('settings_form.listing_filters.open'))->default(true),
            ]);
    }

    public function toState(array $value): array
    {
        return app(CategoryFilterPlan::class)->normalise($value);
    }

    public function fromState(array $state, array $stored): array
    {
        // An emptied list would fall back to the config set, so it is stored as every group hidden instead.
        $rows = array_values(array_filter($state, is_array(...)));

        return $rows === [] ? array_map(static fn (array $row): array => ['visible' => false] + $row, app(CategoryFilterPlan::class)->normalise([])) : app(CategoryFilterPlan::class)->normalise($rows);
    }

    /**
     * Group key => the name the storefront gives it.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $currency = app(BaseCurrency::class)->code();

        return collect(app(CategoryFilterPlan::class)->availableKeys())
            ->mapWithKeys(static fn (string $key): array => [$key => (string) __('listing.groups.'.$key, ['currency' => $currency])])
            ->all();
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Services\Merchant\MerchantCustomLabels;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

/**
 * `seo.merchant_custom_labels`: list of {index, rule, options}; the options depend on the rule (MerchantCustomLabels).
 */
final readonly class MerchantCustomLabelsField implements StructuredField
{
    private const array RULES = [
        MerchantCustomLabels::RULE_CATEGORY,
        MerchantCustomLabels::RULE_PRICE_BAND,
        MerchantCustomLabels::RULE_ON_SALE,
        MerchantCustomLabels::RULE_PRODUCT_TYPE,
        MerchantCustomLabels::RULE_STOCK,
        MerchantCustomLabels::RULE_FIXED,
    ];

    /** @var array<string, list<string>> rule => text options */
    private const array TEXT_OPTIONS = [
        MerchantCustomLabels::RULE_ON_SALE => ['on', 'off'],
        MerchantCustomLabels::RULE_STOCK => ['in', 'out'],
        MerchantCustomLabels::RULE_FIXED => ['value'],
    ];

    private const int LABEL_MAX_LENGTH = 100;

    public function component(string $key, string $label): Repeater
    {
        $indexes = array_combine(range(0, max(0, config()->integer('merchant.custom_label_count') - 1)), array_map(static fn (int $index): string => 'custom_label_'.$index, range(0, max(0, config()->integer('merchant.custom_label_count') - 1))));

        $textInputs = [];

        foreach (self::TEXT_OPTIONS as $rule => $options) {
            foreach ($options as $option) {
                $textInputs[] = TextInput::make('options.'.$option)->label(__('settings_form.custom_labels.options.'.$option))->maxLength(self::LABEL_MAX_LENGTH)
                    ->visible(static fn (Get $get): bool => $get('rule') === $rule);
            }
        }

        return Repeater::make($key)->label($label)->columnSpanFull()->columns(2)->addActionLabel(__('settings_form.custom_labels.add'))->schema([
            Select::make('index')->label(__('settings_form.custom_labels.index'))->options($indexes)->required(),
            Select::make('rule')->label(__('settings_form.custom_labels.rule'))->options(array_combine(self::RULES, array_map(static fn (string $rule): string => (string) __('settings_form.custom_labels.rules.'.$rule), self::RULES)))->required()->live(),
            ...$textInputs,
            Repeater::make('options.bands')->label(__('settings_form.custom_labels.bands'))->columns(2)->columnSpanFull()->visible(static fn (Get $get): bool => $get('rule') === MerchantCustomLabels::RULE_PRICE_BAND)->schema([
                TextInput::make('max_minor')->label(__('settings_form.custom_labels.max_minor'))->integer()->minValue(0)->helperText(__('settings_form.custom_labels.max_minor_hint')),
                TextInput::make('label')->label(__('settings_form.custom_labels.band_label'))->required()->maxLength(self::LABEL_MAX_LENGTH),
            ]),
        ]);
    }

    public function toState(array $value): array
    {
        return array_values(array_filter($value, is_array(...)));
    }

    public function fromState(array $state, array $stored): array
    {
        $rules = [];

        foreach (array_filter($state, is_array(...)) as $row) {
            $rule = (string) ($row['rule'] ?? '');
            $options = (array) ($row['options'] ?? []);

            $kept = match ($rule) {
                MerchantCustomLabels::RULE_PRICE_BAND => ['bands' => array_values(array_map(static fn (array $band): array => ($band['max_minor'] ?? '') === ''
                    ? ['label' => (string) $band['label']]
                    : ['max_minor' => (int) $band['max_minor'], 'label' => (string) $band['label']], array_filter((array) ($options['bands'] ?? []), is_array(...))))],
                default => array_intersect_key($options, array_flip(self::TEXT_OPTIONS[$rule] ?? [])),
            };

            $rules[] = ['index' => (int) ($row['index'] ?? 0), 'rule' => $rule, 'options' => $kept];
        }

        return $rules;
    }
}

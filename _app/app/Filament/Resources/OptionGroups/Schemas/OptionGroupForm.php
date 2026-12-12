<?php

declare(strict_types=1);

namespace App\Filament\Resources\OptionGroups\Schemas;

use App\Enums\OptionCardImageRatio;
use App\Enums\OptionDisplayMode;
use App\Enums\OptionSelectionMode;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\RichTextField;
use App\Filament\Schemas\TranslationTabs;
use App\Models\OptionGroup;
use App\Services\Catalog\OptionGroupUsage;
use App\Services\Database\CodeKeyNormalizer;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

final class OptionGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('code_key')
                    ->label(__('admin.catalog.code_key'))
                    ->helperText(__('admin.catalog.code_key_hint'))
                    ->required()
                    ->maxLength(64)
                    ->regex(CodeKeyNormalizer::PATTERN)
                    ->validationMessages(['regex' => (string) __('admin.catalog.code_key_format')])
                    ->unique(ignoreRecord: true)
                    ->disabled(static fn (?OptionGroup $record): bool => $record instanceof OptionGroup)
                    ->dehydrated(static fn (?OptionGroup $record): bool => ! $record instanceof OptionGroup),
                TextInput::make('sort_order')->label(__('admin.catalog.sort_order'))->integer()->minValue(0)->default(0)->required(),
                Select::make('selection_mode')->label(__('admin.catalog.selection_mode'))->options(EnumOptions::for(OptionSelectionMode::class))->required()->default('single'),
                Select::make('display_mode')->label(__('admin.catalog.display_mode'))->options(EnumOptions::for(OptionDisplayMode::class))->required()->default('list')->live(),
                Select::make('card_columns')->label(__('wizard_details.card_columns'))->helperText(__('wizard_details.card_columns_hint'))->options(array_combine(OptionGroup::CARD_COLUMN_CHOICES, array_map(strval(...), OptionGroup::CARD_COLUMN_CHOICES)))->required()->default(3)
                    ->visible(static fn (Get $get): bool => $get('display_mode') === OptionDisplayMode::Card->value),
                Select::make('card_image_ratio')->label(__('wizard_details.card_image_ratio'))->options(EnumOptions::for(OptionCardImageRatio::class))->required()->default('square')
                    ->visible(static fn (Get $get): bool => $get('display_mode') === OptionDisplayMode::Card->value),
                Toggle::make('shares_step_with_previous')->label(__('wizard_details.shares_step'))->helperText(__('wizard_details.shares_step_hint')),
                Toggle::make('is_feature_only')->label(__('wizard_details.feature_only'))->helperText(__('wizard_details.feature_only_hint'))->live(),
                Toggle::make('is_quick_filter')->label(__('wizard_details.quick_filter'))->helperText(__('wizard_details.quick_filter_hint'))->visible(static fn (Get $get): bool => (bool) $get('is_feature_only')),
                Toggle::make('is_asked_before_size')->label(__('wizard_details.asked_before_size'))->helperText(__('wizard_details.asked_before_size_hint')),
            ]),
            TranslationTabs::card(static fn (string $prefix): array => [
                TextInput::make($prefix.'.name')->label(__('admin.catalog.name'))->maxLength(100),
                RichTextField::make($prefix.'.help_text')->label(__('admin.catalog.description'))->maxLength(2000),
            ], requiresMainName: true),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Toggle::make('is_active')->label(__('admin.catalog.is_active'))->helperText(__('queue_hints.group_off_help'))->default(true)
                    ->rules([static fn (?OptionGroup $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $products = ! $record instanceof OptionGroup || (bool) $value ? 0 : app(OptionGroupUsage::class)->publishedProductsRequiring($record->id);

                        if ($products > 0) {
                            $fail(__('queue_hints.group_still_required', ['count' => $products]));
                        }
                    }]),
            ]),
        ]);
    }
}

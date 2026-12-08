<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\PriceAdjustmentKind;
use App\Filament\Schemas\MinorUnitInput;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Services\Localization\Locales;
use App\Services\Pricing\NegativeSurchargeGuard;
use App\Services\Pricing\PriceEntry;
use App\Services\Regions\BaseCurrency;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Values of the assigned groups this product may use (SCT-06): only options of assigned groups are offered, and the
 * group is derived from the option so the composite foreign keys always hold.
 */
final class OptionValuesRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'optionLinks';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.catalog.option_values');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('option_id')
                ->label(__('admin.catalog.options'))
                ->options(fn (?ProductOption $record): array => $this->availableOptions($record))
                ->searchable()
                ->required()
                ->disabled(static fn (?ProductOption $record): bool => $record instanceof ProductOption)
                ->dehydrated(static fn (?ProductOption $record): bool => ! $record instanceof ProductOption),
            MinorUnitInput::makeNullable('price_adjustment_override_minor', signed: true)
                ->label(__('admin.catalog.price_override').' ('.app(BaseCurrency::class)->code().')')
                ->helperText(static fn (): string => app(PriceEntry::class)->hint())
                ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
                ->disabled(static fn (): bool => ! Auth::user()?->can('edit_prices'))
                ->dehydrated(static fn (): bool => (bool) Auth::user()?->can('edit_prices'))
                // FYT-25: a reduction is allowed, a list price below zero is not.
                ->rule(fn (Get $get, ?ProductOption $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                    $optionId = $record instanceof ProductOption ? $record->option_id : (int) $get('option_id');
                    $override = $value === null || $value === '' ? null : MinorUnitInput::parseSigned((string) $value);

                    // FYT-23a: a percentage surcharge has no product override; its rate is the value's own.
                    if ($override !== null && Option::query()->whereKey($optionId)->value('price_adjustment_kind') === PriceAdjustmentKind::Percent) {
                        $fail((string) __('price_entry.no_percent_override'));

                        return;
                    }

                    if ($optionId > 0 && app(NegativeSurchargeGuard::class)->brokenProduct(overrides: [$optionId => $override], onlyProductId: (int) $this->getOwnerRecord()->getKey(), newOptionId: $optionId) instanceof Product) {
                        $fail((string) __('price_entry.below_zero_here'));
                    }
                }),
            Toggle::make('is_active')->label(__('admin.catalog.is_active'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.product_option.one'))
            ->pluralModelLabel((string) __('model_labels.relation.product_option.many'))
            ->columns([
                TextColumn::make('option')->label(__('admin.catalog.options'))->state(static fn (ProductOption $record): string => $record->option instanceof Option ? (string) ($record->option->translated('name', app(Locales::class)->default()->code) ?? $record->option->value_key) : ''),
                IconColumn::make('is_active')->label(__('admin.catalog.is_active'))->boolean(),
            ])
            ->modifyQueryUsing(static fn ($query) => $query->with('option.translations'))
            ->headerActions([
                CreateAction::make()->using(function (array $data): Model {
                    $option = Option::query()->whereKey($data['option_id'])->firstOrFail();
                    $link = new ProductOption($data);
                    $link->setAttribute('product_id', $this->getOwnerRecord()->getKey());
                    $link->setAttribute('option_group_id', $option->option_group_id);
                    $link->save();

                    return $link;
                }),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /**
     * The values not linked yet, and the edited link's own value (its locked field must still hold a valid choice).
     *
     * @return array<int, string>
     */
    private function availableOptions(?ProductOption $current = null): array
    {
        $groups = ProductOptionGroup::query()->where('product_id', $this->getOwnerRecord()->getKey())->get()->map(static fn (ProductOptionGroup $link): int => $link->option_group_id)->all();
        $used = ProductOption::query()->where('product_id', $this->getOwnerRecord()->getKey())->get()->map(static fn (ProductOption $link): int => $link->option_id)->reject(static fn (int $id): bool => $id === $current?->option_id)->all();

        return Option::query()
            ->with('translations')
            ->whereIn('option_group_id', $groups)
            ->whereNotIn('id', $used)
            ->get()
            ->mapWithKeys(static fn (Option $option): array => [$option->id => (string) ($option->translated('name', app(Locales::class)->default()->code) ?? $option->value_key)])
            ->all();
    }
}

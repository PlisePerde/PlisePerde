<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Support\MissingPrerequisite;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Services\Catalog\OptionGroupUnlinkGuard;
use App\Services\Localization\Locales;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Option groups assigned to the product (SCT-05): a group is assigned once.
 */
final class OptionGroupsRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'optionGroupLinks';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.catalog.option_groups');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            MissingPrerequisite::optionGroup()->visible(static fn (): bool => ! MissingPrerequisite::hasOptionGroup()),
            Select::make('option_group_id')
                ->label(__('admin.catalog.option_groups'))
                ->options(fn (?ProductOptionGroup $record): array => $record instanceof ProductOptionGroup ? $this->assignedGroup($record) : $this->unassignedGroups())
                ->disabled(static fn (?ProductOptionGroup $record): bool => $record instanceof ProductOptionGroup)
                ->required()
                ->live()
                // The wizard asks the groups in this order; a new link starts at the group's place in the agreed step order (Q-09).
                ->afterStateUpdated(static function (Set $set, mixed $state): void {
                    $set('sort_order', (int) OptionGroup::query()->whereKey($state)->value('sort_order'));
                }),
            Toggle::make('is_required')->label(__('admin.catalog.is_required'))->default(true),
            // Only a value this product may use can be its default (publication condition 3); values are added on the next tab.
            Select::make('default_option_id')
                ->label(__('option_defaults.default_value'))
                ->helperText(__('option_defaults.hint'))
                ->options(fn (?ProductOptionGroup $record): array => $record instanceof ProductOptionGroup ? $this->usableValues($record) : [])
                ->visible(static fn (?ProductOptionGroup $record): bool => $record instanceof ProductOptionGroup)
                ->rule(fn (?ProductOptionGroup $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    if ($value !== null && $value !== '' && (! $record instanceof ProductOptionGroup || ! array_key_exists((int) $value, $this->usableValues($record)))) {
                        $fail(__('option_defaults.not_usable'));
                    }
                }),
            TextInput::make('sort_order')->label(__('admin.catalog.sort_order'))->integer()->minValue(0)->default(0)->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.product_option_group.one'))
            ->pluralModelLabel((string) __('model_labels.relation.product_option_group.many'))
            ->columns([
                TextColumn::make('group')->label(__('admin.catalog.option_groups'))->state(static fn (ProductOptionGroup $record): string => $record->group instanceof OptionGroup ? (string) ($record->group->translated('name', app(Locales::class)->default()->code) ?? $record->group->code_key) : ''),
                TextColumn::make('default_value')->label(__('option_defaults.default_value'))->state(static fn (ProductOptionGroup $record): string => (string) ($record->defaultOption?->translated('name', app(Locales::class)->default()->code) ?? $record->defaultOption->value_key ?? '—')),
                IconColumn::make('is_required')->label(__('admin.catalog.is_required'))->boolean(),
            ])
            ->modifyQueryUsing(static fn ($query) => $query->with(['group.translations', 'defaultOption.translations']))
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make()->using(function (array $data): Model {
                    $link = new ProductOptionGroup($data);
                    $link->setAttribute('product_id', $this->getOwnerRecord()->getKey());
                    $link->save();

                    return $link;
                }),
            ])
            ->recordActions([
                EditAction::make()->using(static function (ProductOptionGroup $record, array $data): ProductOptionGroup {
                    $default = $data['default_option_id'] ?? null;
                    $record->forceFill(['is_required' => (bool) $data['is_required'], 'sort_order' => (int) $data['sort_order'], 'default_option_id' => is_numeric($default) ? (int) $default : null])->save();

                    return $record;
                }),
                DeleteAction::make()->before(static function (DeleteAction $action, ProductOptionGroup $record): void {
                    $count = app(OptionGroupUnlinkGuard::class)->dependentVariants($record);

                    if ($count > 0) {
                        Notification::make()->danger()->title((string) __('admin.catalog.option_group_in_use', ['count' => $count]))->send();
                        $action->halt();
                    }
                }),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private function assignedGroup(ProductOptionGroup $link): array
    {
        return $link->group instanceof OptionGroup ? [$link->option_group_id => (string) ($link->group->translated('name', app(Locales::class)->default()->code) ?? $link->group->code_key)] : [];
    }

    /**
     * @return array<int, string> the active values of this group the product may use
     */
    private function usableValues(ProductOptionGroup $link): array
    {
        $locale = app(Locales::class)->default()->code;
        $linked = ProductOption::query()->where('product_id', $link->product_id)->where('option_group_id', $link->option_group_id)->where('is_active', true)->pluck('option_id')->all();

        return Option::query()->with('translations')->whereIn('id', $linked)->where('is_active', true)->orderBy('sort_order')->get()
            ->mapWithKeys(static fn (Option $option): array => [$option->id => (string) ($option->translated('name', $locale) ?? $option->value_key)])->all();
    }

    /**
     * @return array<int, string>
     */
    private function unassignedGroups(): array
    {
        $assigned = ProductOptionGroup::query()->where('product_id', $this->getOwnerRecord()->getKey())->get()->map(static fn (ProductOptionGroup $link): int => $link->option_group_id)->all();

        return OptionGroup::query()
            ->with('translations')
            ->whereNotIn('id', $assigned)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (OptionGroup $group): array => [$group->id => (string) ($group->translated('name', app(Locales::class)->default()->code) ?? $group->code_key)])
            ->all();
    }
}

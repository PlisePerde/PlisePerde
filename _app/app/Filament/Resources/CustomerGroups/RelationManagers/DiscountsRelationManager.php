<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomerGroups\RelationManagers;

use App\Filament\Resources\CustomerGroups\RuleValidity;
use App\Filament\Schemas\MinorUnitInput;
use App\Models\CustomerGroup;
use App\Models\CustomerGroupDiscount;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use App\Services\Localization\MoneyFormatter;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Dealer discounts of a group: everything, one category or one product, as a percentage kept in basis points (B2B-23).
 * One rule per scope target; the most specific one wins at pricing time and rules are never added (B2B-10, B2B-11).
 */
final class DiscountsRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'discounts';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.groups.discounts');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('scope')->label(__('admin.groups.scope'))->required()->live()->options(['all' => __('admin.groups.scopes.all'), 'category' => __('admin.groups.scopes.category'), 'product' => __('admin.groups.scopes.product')])
                ->disabled(static fn (?CustomerGroupDiscount $record): bool => $record instanceof CustomerGroupDiscount)->dehydrated(static fn (?CustomerGroupDiscount $record): bool => ! $record instanceof CustomerGroupDiscount),
            Select::make('category_id')->label(__('admin.groups.category'))->searchable()->options(fn (): array => $this->names('categories', 'category_translations', 'category_id'))
                ->required(static fn (Get $get): bool => $get('scope') === 'category')->visible(static fn (Get $get): bool => $get('scope') === 'category')
                ->disabled(static fn (?CustomerGroupDiscount $record): bool => $record instanceof CustomerGroupDiscount)->dehydrated(static fn (?CustomerGroupDiscount $record): bool => ! $record instanceof CustomerGroupDiscount),
            Select::make('product_id')->label(__('admin.groups.product'))->searchable()->options(fn (): array => $this->names('products', 'product_translations', 'product_id'))
                ->required(static fn (Get $get): bool => $get('scope') === 'product')->visible(static fn (Get $get): bool => $get('scope') === 'product')
                ->disabled(static fn (?CustomerGroupDiscount $record): bool => $record instanceof CustomerGroupDiscount)->dehydrated(static fn (?CustomerGroupDiscount $record): bool => ! $record instanceof CustomerGroupDiscount),
            TextInput::make('discount_percent')->label(__('admin.groups.percent'))->required()->numeric()->minValue(0.01)->maxValue(100),
            DateTimePicker::make('valid_from')->label(__('admin.coupons.starts')),
            DateTimePicker::make('valid_until')->label(__('admin.coupons.ends'))->after('valid_from'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.discount.one'))
            ->pluralModelLabel((string) __('model_labels.relation.discount.many'))
            ->recordTitleAttribute('scope_key')
            // The category and product names come with the rows in the same query, so the list costs the same however many rules it has.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->addSelect([
                'category_name' => DB::table('category_translations')->select('name')->whereColumn('category_translations.category_id', 'customer_group_discounts.category_id')->where('locale', $this->defaultLocale())->limit(1),
                'product_name' => DB::table('product_translations')->select('name')->whereColumn('product_translations.product_id', 'customer_group_discounts.product_id')->where('locale', $this->defaultLocale())->limit(1),
            ]))
            ->columns([
                TextColumn::make('scope')->label(__('admin.groups.scope'))->formatStateUsing(static fn (string $state): string => (string) __('admin.groups.scopes.'.$state)),
                TextColumn::make('target')->label(__('admin.groups.target'))->state(fn (CustomerGroupDiscount $record): string => $this->targetName($record))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $target) use ($search): void {
                        $target->getQuery()->whereIn('customer_group_discounts.product_id', DB::table('product_translations')->select('product_id')->whereLike('name', '%'.$search.'%'))
                            ->orWhereIn('customer_group_discounts.category_id', DB::table('category_translations')->select('category_id')->whereLike('name', '%'.$search.'%'));
                    })),
                TextColumn::make('discount_bp')->label(__('admin.groups.percent'))->formatStateUsing(static fn (int $state): string => app(MoneyFormatter::class)->percent($state, app()->getLocale())),
                ...RuleValidity::columns(),
            ])
            ->filters([RuleValidity::filter()])
            ->defaultSort('id')
            ->headerActions([
                CreateAction::make()->using(function (array $data): Model {
                    $attributes = $this->attributes($data);
                    $group = $this->group();

                    if (DB::table('customer_group_discounts')->where('customer_group_id', $group->id)->where('scope_key', $attributes['scope_key'])->exists()) {
                        throw ValidationException::withMessages(['mountedActions.0.data.scope' => (string) __('admin.groups.duplicate')]);
                    }

                    $discount = new CustomerGroupDiscount($attributes + ['customer_group_id' => $group->id]);

                    try {
                        $discount->save();
                    } catch (UniqueConstraintViolationException) {
                        // Two staff saved the same scope at once: the unique index (uq_group_discounts_scope) kept one rule.
                        throw ValidationException::withMessages(['mountedActions.0.data.scope' => (string) __('admin.groups.duplicate')]);
                    }

                    $this->audit('discount_created', $discount);

                    return $discount;
                }),
            ])
            ->recordActions([
                EditAction::make()->mutateRecordDataUsing(static fn (array $data): array => $data + ['discount_percent' => MinorUnitInput::format((int) $data['discount_bp'])])->using(function (Model $record, array $data): Model {
                    assert($record instanceof CustomerGroupDiscount);
                    $record->update(['discount_bp' => MinorUnitInput::parse((string) $data['discount_percent']), 'valid_from' => $data['valid_from'] ?? null, 'valid_until' => $data['valid_until'] ?? null]);
                    $this->audit('discount_changed', $record);

                    return $record;
                }),
                DeleteAction::make()->after(fn (CustomerGroupDiscount $record) => $this->audit('discount_deleted', $record)),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $scope = (string) $data['scope'];
        $category = $scope === 'category' ? (int) $data['category_id'] : null;
        $product = $scope === 'product' ? (int) $data['product_id'] : null;

        return [
            'scope' => $scope, 'category_id' => $category, 'product_id' => $product, 'discount_bp' => MinorUnitInput::parse((string) $data['discount_percent']),
            'scope_key' => match ($scope) {
                'category' => 'category:'.$category, 'product' => 'product:'.$product, default => 'all'
            },
            'valid_from' => $data['valid_from'] ?? null, 'valid_until' => $data['valid_until'] ?? null,
        ];
    }

    private function group(): CustomerGroup
    {
        $owner = $this->getOwnerRecord();
        assert($owner instanceof CustomerGroup);

        return $owner;
    }

    /**
     * @return array<int, string>
     */
    private function names(string $table, string $translations, string $foreignKey): array
    {
        $locale = app(Locales::class)->default()->code;

        return DB::table($table)->join($translations, $translations.'.'.$foreignKey, '=', $table.'.id')->where($translations.'.locale', $locale)->orderBy($translations.'.name')->pluck($translations.'.name', $table.'.id')->all();
    }

    private function targetName(CustomerGroupDiscount $discount): string
    {
        return match ($discount->scope) {
            'category' => (string) $discount->getAttribute('category_name'),
            'product' => (string) $discount->getAttribute('product_name'),
            default => (string) __('admin.groups.everything'),
        };
    }

    private function defaultLocale(): string
    {
        return app(Locales::class)->default()->code;
    }

    private function audit(string $event, CustomerGroupDiscount $discount): void
    {
        app(AuditLogger::class)->record('customers', $event, 'Dealer discount '.$event, ['group_id' => $discount->customer_group_id, 'scope_key' => $discount->scope_key, 'discount_bp' => $discount->discount_bp], $discount);
    }
}

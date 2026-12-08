<?php

declare(strict_types=1);

namespace App\Filament\Resources\Suppliers;

use App\Filament\Resources\Suppliers\Pages\CreateSupplier;
use App\Filament\Resources\Suppliers\Pages\EditSupplier;
use App\Filament\Resources\Suppliers\Pages\ListSuppliers;
use App\Filament\Resources\Suppliers\RelationManagers\MaterialPricesRelationManager;
use App\Filament\Schemas\FormLayout;
use App\Models\Supplier;
use App\Services\Customers\TaxNumberCheck;
use App\Services\Identity\PhoneDisplay;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Purchasing\SupplierRecord;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

/**
 * Suppliers (docs/06-panels/blueprints/admin-purchasing.md). Retired with is_active, never deleted.
 */
final class SupplierResource extends Resource
{
    /** How much a person may type; the stored E.164 form is shorter. */
    private const int PHONE_INPUT_MAX = 32;

    #[\Override]
    protected static ?string $model = Supplier::class;

    #[\Override]
    protected static ?string $slug = 'supplier';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            FormLayout::card(__('form_layout.cards.company'), [
                TextInput::make('name')->label(__('admin.purchasing.name'))->required()->maxLength(255),
                TextInput::make('tax_number')->label(__('admin.purchasing.tax_number'))->maxLength(20)->live(onBlur: true)
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        // A number of ten or eleven digits must carry its check digit; letters mean a number of another country and are not checked.
                        if (filled($value) && TaxNumberCheck::of((string) $value) === TaxNumberCheck::INVALID) {
                            $fail((string) __('admin_operations.supplier.tax_number_invalid'));
                        }
                    })
                                // The same number on two cards is allowed (branches), but it is usually a card entered twice.
                    ->helperText(static function (?string $state, ?Supplier $record): ?string {
                        $other = filled($state) ? app(SupplierRecord::class)->otherWithTaxNumber($state, $record?->id) : null;

                        return $other === null ? null : (string) __('order_ops.supplier.same_tax', ['name' => $other]);
                    }),
                TextInput::make('tax_office')->label(__('admin_operations.supplier.tax_office'))->maxLength(150),
                TextInput::make('payment_terms')->label(__('admin.purchasing.payment_terms'))->maxLength(255),
            ]),
            FormLayout::card(__('form_layout.cards.contact'), [
                TextInput::make('contact_name')->label(__('admin.purchasing.contact'))->maxLength(200),
                TextInput::make('email')->label(__('admin.purchasing.email'))->email()->maxLength(254),
                // The text is read as people write it (spaces, brackets); only the normalized E.164 form must fit the 16-character column.
                TextInput::make('phone')->label(__('admin.purchasing.phone'))->tel()->telRegex('/^[+0-9()\s.\-]+$/')->maxLength(self::PHONE_INPUT_MAX)
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (filled($value) && app(PhoneNormalizer::class)->toE164((string) $value) === null) {
                            $fail((string) __('admin_operations.supplier.phone_invalid'));
                        }
                    })
                    // Stored the way customers' numbers are (E.164), shown the way people write it.
                    ->dehydrateStateUsing(static fn (mixed $state): ?string => filled($state) ? (app(PhoneNormalizer::class)->toE164((string) $state) ?? (string) $state) : null),
            ]),
            FormLayout::card(__('form_layout.cards.notes'), [
                Textarea::make('notes')->label(__('admin.orders.note'))->columnSpanFull()->maxLength(2000),
            ]),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Toggle::make('is_active')->label(__('admin.materials.active'))->default(true)->live(),
                Callout::make(__('order_ops.supplier.deactivate'))->warning()->columnSpanFull()
                    ->description(static fn (?Supplier $record): ?string => $record instanceof Supplier ? self::dependants($record) : null)
                    ->visible(static fn (Get $get, ?Supplier $record): bool => $record instanceof Supplier && ! $get('is_active') && self::dependants($record) !== null),
            ]),
            FormLayout::aside(__('form_layout.cards.purchasing'), [
                Select::make('currency_code')->label(__('admin.purchasing.currency'))->required()->options(static fn (): array => DB::table('currencies')->orderBy('code')->pluck('code', 'code')->all())
                    ->disabled(static fn (?Supplier $record): bool => self::currencyIsLocked($record))->dehydrated(static fn (?Supplier $record): bool => ! self::currencyIsLocked($record))
                    ->helperText(static fn (?Supplier $record): ?string => self::currencyIsLocked($record) ? (string) __('admin.purchasing.currency_locked') : null),
                TextInput::make('default_lead_days')->label(__('admin.purchasing.lead_days'))->suffix(__('units.days'))->integer()->minValue(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.purchasing.name'))->searchable(),
                TextColumn::make('contact_name')->label(__('admin.purchasing.contact'))->placeholder('—'),
                TextColumn::make('phone')->label(__('admin.purchasing.phone'))->placeholder('—')->formatStateUsing(static fn (?string $state): string => app(PhoneDisplay::class)->format($state)),
                TextColumn::make('default_lead_days')->label(__('admin.purchasing.lead_days'))->placeholder('—'),
                TextColumn::make('currency_code')->label(__('admin.purchasing.currency')),
                IconColumn::make('is_active')->label(__('admin.materials.active'))->boolean(),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.materials.active')),
                SelectFilter::make('currency_code')->label(__('admin.purchasing.currency'))->options(static fn (): array => DB::table('suppliers')->distinct()->orderBy('currency_code')->pluck('currency_code', 'currency_code')->all()),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [MaterialPricesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuppliers::route('/'),
            'create' => CreateSupplier::route('/create'),
            'edit' => EditSupplier::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.supplier');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.purchasing.suppliers');
    }

    /**
     * What is left hanging when the supplier is switched off: open orders and materials only they offer.
     */
    private static function dependants(Supplier $supplier): ?string
    {
        $record = app(SupplierRecord::class);
        $open = $record->performance($supplier->id)['open'];
        $only = $record->onlySourceOf($supplier->id);
        $parts = array_filter([
            $open === 0 ? null : (string) __('order_ops.supplier.open_orders', ['count' => $open]),
            $only === [] ? null : (string) __('order_ops.supplier.only_source', ['codes' => implode(', ', $only)]),
        ]);

        return $parts === [] ? null : implode(' ', $parts);
    }

    /**
     * Price lines and purchase orders carry the supplier currency they were agreed in, so it is frozen once either exists.
     */
    private static function currencyIsLocked(?Supplier $supplier): bool
    {
        return $supplier instanceof Supplier
            && (DB::table('supplier_materials')->where('supplier_id', $supplier->id)->exists() || DB::table('purchase_orders')->where('supplier_id', $supplier->id)->exists());
    }
}

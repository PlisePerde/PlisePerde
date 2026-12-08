<?php

declare(strict_types=1);

namespace App\Filament\Resources\TaxClasses;

use App\Filament\Resources\TaxClasses\Pages\EditTaxClass;
use App\Filament\Resources\TaxClasses\Pages\ListTaxClasses;
use App\Filament\Resources\TaxClasses\RelationManagers\RateHistoryRelationManager;
use App\Filament\Schemas\FormLayout;
use App\Models\TaxClass;
use App\Services\Regions\HomeTaxRate;
use App\Services\Regions\ProtectedTaxClasses;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * Tax classes at /admin/tax-class/: seeded and never deleted; admins and accounting rename or retire them (BLG-20).
 */
final class TaxClassResource extends Resource
{
    #[\Override]
    protected static ?string $model = TaxClass::class;

    #[\Override]
    protected static ?string $slug = 'tax-class';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('code_key')->label(__('admin.regions.code'))->disabled()->dehydrated(false),
                TextInput::make('name')->label(__('admin.regions.name'))->required()->maxLength(100),
                Toggle::make('is_active')->label(__('admin.regions.active'))
                    ->helperText(static fn (?TaxClass $record): string => trim(__('tax_guards.active_meaning').' '.(($count = self::productCount($record)) > 0 ? (string) __('tax_guards.class_in_use', ['count' => $count]) : '')))
                    ->rule(static fn (?TaxClass $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $count = self::productCount($record);

                        if (! $value && $record?->is_active === true && $count > 0) {
                            $fail((string) __('tax_guards.class_in_use', ['count' => $count]));
                        }
                    }),
            ]),
        ]);
    }

    private static function productCount(?TaxClass $class): int
    {
        return $class instanceof TaxClass ? app(ProtectedTaxClasses::class)->productCount((int) $class->getKey()) : 0;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code_key')->label(__('admin.regions.code'))->badge(),
                TextColumn::make('name')->label(__('admin.regions.name'))->searchable(),
                TextColumn::make('products')->label(__('tax_class_list.products'))->state(static fn (TaxClass $record): int => self::productCount($record))->numeric(),
                TextColumn::make('home_rate')->label(__('tax_class_list.home_rate'))->badge()
                    ->state(static fn (TaxClass $record): string => app(HomeTaxRate::class)->of((int) $record->getKey()) ?? (string) __('tax_class_list.no_rate'))
                    ->color(static fn (TaxClass $record): string => app(HomeTaxRate::class)->of((int) $record->getKey()) === null ? 'warning' : 'gray'),
                IconColumn::make('is_active')->label(__('admin.regions.active'))->boolean(),
            ])
            ->defaultSort('code_key')
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.regions.active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RateHistoryRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListTaxClasses::route('/'), 'edit' => EditTaxClass::route('/{record}/edit')];
    }

    public static function getModelLabel(): string
    {
        return __('admin.regions.tax_class');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.regions.tax_classes');
    }
}

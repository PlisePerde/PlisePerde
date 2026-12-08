<?php

declare(strict_types=1);

namespace App\Filament\Resources\Colours;

use App\Enums\ColourFamily;
use App\Filament\Resources\Colours\Pages\CreateColour;
use App\Filament\Resources\Colours\Pages\EditColour;
use App\Filament\Resources\Colours\Pages\ListColours;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Support\AuditedToggleColumn;
use App\Models\Colour;
use App\Services\Catalog\Colours\ColourEditor;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The colour dictionary products and fabric values choose from (docs/06-panels/blueprints/admin-colour.md). A colour is
 * switched off, never deleted.
 */
final class ColourResource extends Resource
{
    #[\Override]
    protected static ?string $model = Colour::class;

    #[\Override]
    protected static ?string $slug = 'colour';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            TranslationTabs::card(static fn (string $prefix): array => [
                TextInput::make($prefix.'.name')->label(__('colours.fields.name'))->maxLength(60),
            ], requiresMainName: true),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                TextInput::make('code_key')->label(__('colours.fields.code'))->helperText(__('admin.catalog.code_key_hint'))
                    ->required()->maxLength(40)->regex('/^[a-z0-9_]+$/')->unique(ignoreRecord: true)
                    ->disabled(static fn (?Colour $record): bool => $record instanceof Colour)
                    ->dehydrated(static fn (?Colour $record): bool => ! $record instanceof Colour),
                ColorPicker::make('colour_hex')->label(__('colours.fields.hex'))->required()->regex('/^#[0-9A-Fa-f]{6}$/'),
                Select::make('family_key')->label(__('colours.fields.family'))->helperText(__('colours.fields.family_hint'))->options(EnumOptions::for(ColourFamily::class))->required()->native(false),
                Toggle::make('is_active')->label(__('colours.fields.active'))->default(true),
                TextInput::make('sort_order')->label(__('admin.catalog.sort_order'))->integer()->minValue(0)->maxValue(65535)->default(0)->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('colour_hex')->label(__('colours.fields.hex')),
                TextColumn::make('name')->label(__('colours.fields.name'))->state(static fn (Colour $record): string => (string) ($record->translated('name', app(Locales::class)->default()->code) ?? $record->code_key)),
                TextColumn::make('family_key')->label(__('colours.fields.family')),
                TextColumn::make('products')->label(__('colours.fields.used'))->numeric()->state(static fn (Colour $record): int => (int) $record->getAttribute('product_count')),
                AuditedToggleColumn::make('is_active', __('colours.fields.active'), 'content', 'colour_toggled'),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('translations')
                ->addSelect(['product_count' => DB::table('product_colours')->selectRaw('count(*)')->whereColumn('product_colours.colour_id', 'colours.id')]))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                SelectFilter::make('family_key')->label(__('colours.fields.family'))->options(EnumOptions::for(ColourFamily::class)),
                TernaryFilter::make('is_active')->label(__('colours.fields.active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListColours::route('/'),
            'create' => CreateColour::route('/create'),
            'edit' => EditColour::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.colour');
    }

    public static function getPluralModelLabel(): string
    {
        return __('colours.title');
    }

    /**
     * @return array<string, mixed> the state the edit form starts from
     */
    public static function stateOf(Colour $colour): array
    {
        return ['code_key' => $colour->code_key, 'colour_hex' => $colour->colour_hex, 'family_key' => $colour->family_key->value, 'is_active' => $colour->is_active, 'sort_order' => $colour->sort_order, 'translations' => app(ColourEditor::class)->textsOf($colour)];
    }
}

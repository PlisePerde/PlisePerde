<?php

declare(strict_types=1);

namespace App\Filament\Resources\TextOverrides;

use App\Filament\Resources\TextOverrides\Pages\CreateTextOverride;
use App\Filament\Resources\TextOverrides\Pages\EditTextOverride;
use App\Filament\Resources\TextOverrides\Pages\ListTextOverrides;
use App\Filament\Schemas\FormLayout;
use App\Models\TextOverride;
use App\Services\Localization\Locales;
use App\Services\Localization\TextCatalog;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Replaced storefront texts (docs/06-panels/blueprints/admin-text-override.md, ADR-0334): pick a language and a text, type
 * the replacement. Deleting a row brings the language file's text back.
 */
final class TextOverrideResource extends Resource
{
    #[\Override]
    protected static ?string $model = TextOverride::class;

    #[\Override]
    protected static ?string $slug = 'text-override';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                Select::make('locale')->label(__('text_override.locale'))->required()->live()->disabledOn('edit')
                    ->options(static fn (): array => app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => (string) $locale->name])->all()),
                Select::make('text_key')->label(__('text_override.key'))->helperText(__('text_override.key_hint'))->required()->searchable()->native(false)->live()
                    // One condition: a second disabled() would replace disabledOn('edit').
                    ->disabled(static fn (Get $get, string $operation): bool => $operation === 'edit' || blank($get('locale')))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(TextCatalog::class)->search((string) $get('locale'), $search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => is_string($value) ? app(TextCatalog::class)->label($value) : null)
                    ->unique(ignoreRecord: true, modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule->where('locale', (string) $get('locale'))),
                TextEntry::make('original')->label(__('text_override.original'))->columnSpanFull()
                    ->state(static fn (Get $get): string => app(TextCatalog::class)->default((string) $get('locale'), (string) $get('text_key')) ?? '—'),
                Textarea::make('value')->label(__('text_override.value'))->helperText(__('text_override.value_hint'))->required()->rows(4)->maxLength(config()->integer('text_overrides.max_length'))->columnSpanFull()
                    ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        $refusal = app(TextCatalog::class)->refusal((string) $get('locale'), (string) $get('text_key'), (string) $value);

                        if ($refusal !== null) {
                            $fail(__('text_override.refusals.'.$refusal));
                        }
                    }),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('locale')->label(__('text_override.locale'))->badge(),
                TextColumn::make('value')->label(__('text_override.value'))->wrap()->searchable(),
                TextColumn::make('text_key')->label(__('text_override.key'))->searchable(),
                TextColumn::make('updated_at')->label(__('text_override.updated'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('locale')->label(__('text_override.locale'))->options(static fn (): array => app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => (string) $locale->name])->all()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->label(__('text_override.restore'))]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTextOverrides::route('/'),
            'create' => CreateTextOverride::route('/create'),
            'edit' => EditTextOverride::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.text_override');
    }

    public static function getPluralModelLabel(): string
    {
        return __('text_override.title');
    }
}

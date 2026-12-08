<?php

declare(strict_types=1);

namespace App\Filament\Resources\SearchSynonyms;

use App\Filament\Resources\SearchSynonyms\Pages\CreateSearchSynonym;
use App\Filament\Resources\SearchSynonyms\Pages\EditSearchSynonym;
use App\Filament\Resources\SearchSynonyms\Pages\ListSearchSynonyms;
use App\Filament\Schemas\FormLayout;
use App\Models\SearchSynonymGroup;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use App\Services\Search\SynonymGroups;
use App\Services\Search\SynonymTrial;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Search synonym groups (docs/06-panels/blueprints/admin-search-synonym.md, T-4.5.02): terms that should find the same products,
 * for one language or all. Words are shown as typed and compared folded; a one-way group widens only from its source word.
 */
final class SearchSynonymResource extends Resource
{
    #[\Override]
    protected static ?string $model = SearchSynonymGroup::class;

    #[\Override]
    protected static ?string $slug = 'search-synonym';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('source_term')->label(__('content_followups.synonyms.source'))->maxLength(100)->live(onBlur: true)
                    ->visible(static fn (Get $get): bool => (bool) $get('is_one_way'))
                    ->required(static fn (Get $get): bool => (bool) $get('is_one_way')),
                Select::make('locale')->label(__('admin.synonyms.locale'))->default(static fn (): ?string => self::prefilledLocale())->options(static fn (): array => app(Locales::class)->names())->placeholder(__('admin.synonyms.all_locales')),
                TagsInput::make('terms')->label(static fn (Get $get): string => (string) __($get('is_one_way') ? 'content_followups.synonyms.targets' : 'admin.synonyms.terms'))->default(static fn (): array => self::prefilledTerms())->required()->rules(['array', static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    $source = $get('is_one_way') ? (string) $get('source_term') : null;

                    if (is_array($value) && ! app(SynonymGroups::class)->isMeaningful($value, $source, self::localeIn($get))) {
                        $fail(__($source === null ? 'admin.synonyms.terms_help' : 'content_followups.synonyms.targets_help'));
                    }
                }])->live()->helperText(static function (Get $get, ?SearchSynonymGroup $record): string {
                    $words = [...(array) $get('terms'), ...($get('is_one_way') ? [$get('source_term')] : [])];
                    $taken = app(SynonymTrial::class)->taken(app(SynonymGroups::class)->foldedTerms($words, self::localeIn($get)), $record?->id);

                    return $taken === [] ? (string) __($get('is_one_way') ? 'content_followups.synonyms.targets_help' : 'admin.synonyms.terms_help') : (string) __('order_ops.synonyms.taken', ['terms' => implode(', ', $taken)]);
                })->columnSpanFull(),
            ]),
            FormLayout::switches(__('form_layout.cards.options'), [
                Toggle::make('is_one_way')->label(__('content_followups.synonyms.one_way'))->helperText(__('content_followups.synonyms.one_way_help'))->live()->columnSpanFull(),
                Toggle::make('is_active')->label(__('admin.synonyms.active'))->default(true),
            ]),
        ]);
    }

    private static function localeIn(Get $get): ?string
    {
        return is_string($get('locale')) && $get('locale') !== '' ? $get('locale') : null;
    }

    /**
     * The empty-search report links here with ?term=…&locale=… so a missing word becomes a group in one click (ARA-54).
     *
     * @return list<string>
     */
    private static function prefilledTerms(): array
    {
        $term = request()->query('term');

        return is_string($term) && $term !== '' ? [mb_substr($term, 0, 100)] : [];
    }

    private static function prefilledLocale(): ?string
    {
        $locale = request()->query('locale');

        return is_string($locale) && DB::table('locales')->where('code', $locale)->where('is_active', true)->exists() ? $locale : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('terms')->label(__('admin.synonyms.terms'))->state(static fn (SearchSynonymGroup $record): string => app(SynonymGroups::class)->label($record))->wrap()
                    // The search compares the folded forms, so the typed text is folded the same way first.
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        $folded = app(TurkishText::class)->fold($search, app(Locales::class)->default()->code);

                        return $folded === '' ? $query->whereRaw('1 = 0') : $query->whereIn('id', DB::table('search_synonym_terms')->select('search_synonym_group_id')->whereLike('term_folded', '%'.$folded.'%'));
                    }),
                TextColumn::make('locale')->label(__('admin.synonyms.locale'))->placeholder(__('admin.synonyms.all_locales'))->formatStateUsing(static fn (?string $state): ?string => $state === null ? null : (app(Locales::class)->names()[$state] ?? $state)),
                IconColumn::make('is_one_way')->label(__('content_followups.synonyms.one_way'))->boolean(),
                IconColumn::make('is_active')->label(__('admin.synonyms.active'))->boolean(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.synonyms.active')),
                TernaryFilter::make('is_one_way')->label(__('content_followups.synonyms.one_way')),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('testGroup')->label(__('order_ops.synonyms.test'))->color('gray')
                    ->visible(static fn (SearchSynonymGroup $record): bool => (bool) Auth::user()?->can('view', $record))
                    ->modalSubmitAction(false)
                    ->schema(static fn (SearchSynonymGroup $record): array => [
                        TextEntry::make('results')->label(__('order_ops.synonyms.results'))->listWithLineBreaks()
                            ->helperText($record->getAttribute('is_active') ? null : (string) __('order_ops.synonyms.inactive'))
                            ->state(array_map(static fn (array $row): string => (string) __('order_ops.synonyms.line', $row), app(SynonymTrial::class)->results($record))),
                    ]),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSearchSynonyms::route('/'),
            'create' => CreateSearchSynonym::route('/create'),
            'edit' => EditSearchSynonym::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.search_synonym');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.synonyms.title');
    }
}

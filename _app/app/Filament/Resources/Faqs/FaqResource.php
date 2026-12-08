<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs;

use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\RichTextField;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Support\AuditedToggleColumn;
use App\Models\Faq;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Frequently asked questions, one question and answer per language (docs/06-panels/blueprints/admin-faq.md). The texts are saved by
 * FaqEditor; the storefront shows the ready ones on the FAQ page and writes the same pairs into its FAQPage markup (ICR-19).
 */
final class FaqResource extends Resource
{
    #[\Override]
    protected static ?string $model = Faq::class;

    #[\Override]
    protected static ?string $slug = 'faq';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            TranslationTabs::card(static fn (string $prefix): array => [
                TextInput::make($prefix.'.question')->label(__('faq.admin.question'))->maxLength(300),
                RichTextField::make($prefix.'.answer')->label(__('faq.admin.answer'))->helperText(__('faq.admin.answer_hint'))->maxLength(5000),
                Toggle::make($prefix.'.is_ready')->label(__('faq.admin.ready')),
            ], requiresMainName: true, mainFields: ['question', 'answer']),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Toggle::make('is_active')->label(__('faq.admin.active'))->default(true),
                TextInput::make('sort_order')->label(__('faq.admin.sort_order'))->integer()->minValue(0)->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('question')->label(__('faq.admin.question'))->wrap()->state(static fn (Faq $record): string => (string) ($record->translated('question', app(Locales::class)->default()->code) ?? $record->translations->first()->question ?? '—')),
                AuditedToggleColumn::make('is_active', __('faq.admin.active'), 'content', 'faq_toggled'),
                TextColumn::make('ready')->label(__('faq.admin.ready_languages'))->state(static fn (Faq $record): string => $record->translations->where('is_ready', true)->pluck('locale')->sort()->implode(', ') ?: '—'),
                TextColumn::make('sort_order')->label(__('faq.admin.sort_order'))->sortable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('translations'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([TernaryFilter::make('is_active')->label(__('faq.admin.active'))])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.faq');
    }

    public static function getPluralModelLabel(): string
    {
        return __('faq.admin.title');
    }

    /**
     * The state the edit form starts from: the settings and the texts of every language.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Faq $faq): array
    {
        $translations = [];

        foreach ($faq->translations as $translation) {
            $translations[$translation->locale] = $translation->only(['question', 'answer', 'is_ready']);
        }

        return ['is_active' => $faq->is_active, 'sort_order' => $faq->sort_order, 'translations' => $translations];
    }
}

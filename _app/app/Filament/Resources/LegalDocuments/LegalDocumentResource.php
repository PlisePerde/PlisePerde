<?php

declare(strict_types=1);

namespace App\Filament\Resources\LegalDocuments;

use App\Enums\LegalVersionStatus;
use App\Filament\Resources\LegalDocuments\Pages\EditLegalDocument;
use App\Filament\Resources\LegalDocuments\Pages\ListLegalDocuments;
use App\Filament\Resources\LegalDocuments\Pages\ViewLegalDocument;
use App\Filament\Resources\LegalDocuments\RelationManagers\VersionsRelationManager;
use App\Filament\Schemas\SeoSection;
use App\Models\LegalDocument;
use App\Services\Legal\LegalPages;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Legal texts and their versions (docs/06-panels/blueprints/admin-legal-document.md). Documents are fixed by the code; the
 * versions go through draft, legal review, approval and publication on the relation manager.
 */
final class LegalDocumentResource extends Resource
{
    #[\Override]
    protected static ?string $model = LegalDocument::class;

    #[\Override]
    protected static ?string $slug = 'legal-document';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    /**
     * "tr,en" from the grouped column, in alphabetical order, as the panel shows it.
     */
    private static function sortedLocales(string $grouped): string
    {
        $locales = array_filter(explode(',', $grouped));
        sort($locales);

        return $locales === [] ? '—' : implode(', ', $locales);
    }

    /**
     * Active languages without a published text, by name.
     */
    private static function missingLanguages(string $published): ?string
    {
        $have = array_filter(explode(',', $published));
        $missing = app(Locales::class)->active()->reject(static fn ($locale): bool => in_array($locale->code, $have, true))->map(static fn ($locale): string => (string) $locale->name)->all();

        return $missing === [] ? null : implode(', ', $missing);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.legal.document'))->state(static fn (LegalDocument $record): string => self::title($record)),
                TextColumn::make('group')->label(__('admin.legal.group'))->badge()->placeholder('—')
                    ->state(static fn (LegalDocument $record): ?string => ($group = app(LegalPages::class)->groupOf($record->code_key)) === null ? null : (string) __('admin.legal.groups.'.$group)),
                TextColumn::make('published')->label(__('admin.legal.published_in'))->state(static fn (LegalDocument $record): string => self::sortedLocales((string) $record->getAttribute('published_locales'))),
                TextColumn::make('missing')->label(__('order_ops.legal.missing'))->placeholder(__('order_ops.legal.none_missing'))
                    ->state(static fn (LegalDocument $record): ?string => self::missingLanguages((string) $record->getAttribute('published_locales')))
                    ->badge()->color(static fn (LegalDocument $record): string => (bool) $record->getAttribute('requires_order_acceptance') ? 'danger' : 'warning'),
                IconColumn::make('requires_order_acceptance')->label(__('admin.legal.order_acceptance'))->boolean(),
                TextColumn::make('next_effective_at')->label(__('order_ops.legal.next_start'))->dateTime()->placeholder('—'),
                TextColumn::make('drafts')->label(__('admin.legal.drafts'))->state(static fn (LegalDocument $record): int => (int) $record->getAttribute('drafts_count')),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'published_locales' => DB::table('legal_document_versions')->selectRaw('group_concat(locale)')->whereColumn('legal_document_versions.legal_document_id', 'legal_documents.id')->where('status', LegalVersionStatus::Published->value),
                'next_effective_at' => DB::table('legal_document_versions')->selectRaw('min(effective_at)')->whereColumn('legal_document_versions.legal_document_id', 'legal_documents.id')->where('status', LegalVersionStatus::Approved->value),
                'drafts_count' => DB::table('legal_document_versions')->selectRaw('count(*)')->whereColumn('legal_document_versions.legal_document_id', 'legal_documents.id')->whereIn('status', [LegalVersionStatus::Draft->value, LegalVersionStatus::InLegalReview->value, LegalVersionStatus::Approved->value]),
            ]))
            ->filters([
                SelectFilter::make('group')->label(__('admin.legal.group'))
                    ->options(array_combine(array_keys(config()->array('legal.groups')), array_map(static fn (string $group): string => (string) __('admin.legal.groups.'.$group), array_keys(config()->array('legal.groups')))))
                    ->query(static fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereIn('code_key', [config()->string('legal.groups.'.$data['value'].'.index'), ...config()->array('legal.groups.'.$data['value'].'.documents')])
                        : $query),
            ])
            ->defaultSort('id')
            ->recordActions([ViewAction::make(), EditAction::make()->label(__('seo_panel.section'))]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('admin.legal.title'))->columns(['default' => 1, 'md' => 2])->schema([
                TextEntry::make('title')->label(__('admin.legal.document'))->state(static fn (LegalDocument $record): string => self::title($record)),
                TextEntry::make('requires_order_acceptance')->label(__('admin.legal.order_acceptance'))->formatStateUsing(static fn (bool $state): string => $state ? (string) __('admin.legal.yes') : (string) __('admin.legal.no')),
            ]),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([SeoSection::make()->collapsed(false)->columnSpanFull()]);
    }

    public static function getRelations(): array
    {
        return [VersionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalDocuments::route('/'),
            'view' => ViewLegalDocument::route('/{record}'),
            'edit' => EditLegalDocument::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.legal_document');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.legal.title');
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record instanceof LegalDocument ? self::title($record) : null;
    }

    private static function title(LegalDocument $document): string
    {
        return (string) __('store.legal.documents.'.$document->code_key);
    }
}

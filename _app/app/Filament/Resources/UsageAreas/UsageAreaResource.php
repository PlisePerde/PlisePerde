<?php

declare(strict_types=1);

namespace App\Filament\Resources\UsageAreas;

use App\Enums\PublicationStatus;
use App\Enums\UsageAreaGroup;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\UsageAreas\Pages\CreateUsageArea;
use App\Filament\Resources\UsageAreas\Pages\EditUsageArea;
use App\Filament\Resources\UsageAreas\Pages\ListUsageAreas;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\SeoSection;
use App\Filament\Support\DiscardDraftAction;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\Page;
use App\Models\UsageArea;
use App\Services\Content\PageReferences;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The usage areas hub and the page of every space or use (office, kitchen, caravan ...), edited like CMS pages in every active
 * language (docs/06-panels/blueprints/admin-usage-area.md, spec 081). The text, address, status and SEO are saved by PageEditor;
 * the group card beside them (group and order inside the group) by UsageAreaEditor.
 */
final class UsageAreaResource extends Resource
{
    use AddressesRecordsBySlug;

    #[\Override]
    protected static ?string $model = Page::class;

    #[\Override]
    protected static ?string $slug = 'usage-area';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            Callout::make(__('order_ops.content.unpublish_title'))->warning()->columnSpanFull()
                ->description(static fn (?Page $record): string => $record instanceof Page ? (string) __('order_ops.content.unpublish_effect', app(PageReferences::class)->of($record->id)) : '')
                ->visible(static fn (Get $get, ?Page $record): bool => $record instanceof Page && $record->status === PublicationStatus::Published && $get('status') !== PublicationStatus::Published->value),
            ContentBlocksTabs::card('admin.pages', 'summary'),
            SeoSection::faqSection(),
            RelatedLinksSection::make(),
            SeoSection::make()->columnSpanFull(),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class))
                    // The hub is the parent of every usage area page, so it is never archived.
                    ->disableOptionWhen(static fn (string $value, ?Page $record): bool => $value === PublicationStatus::Archived->value && $record?->kind === Page::KIND_USAGE_AREA_HUB),
                PublicationScheduleFields::publishAt(),
            ]),
            FormLayout::aside(__('admin.usage_areas.card'), [
                Select::make('usage.group_key')->label(__('admin.usage_areas.group'))->required()->options(EnumOptions::for(UsageAreaGroup::class))->default(UsageAreaGroup::Housing->value),
                TextInput::make('usage.sort_order')->label(__('admin.usage_areas.sort_order'))->helperText(__('admin.usage_areas.sort_order_hint'))->integer()->minValue(0)->default(0),
            ])->visible(static fn (?Page $record): bool => $record?->kind !== Page::KIND_USAGE_AREA_HUB),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.pages.title_field'))->state(static fn (Page $record): string => (string) ($record->translation(app(Locales::class)->default()->code)->title ?? $record->translations->first()->title ?? '—'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('kind')->label(__('admin.pages.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.usage_areas.kinds.'.$state)),
                TextColumn::make('group')->label(__('admin.usage_areas.group'))->state(static fn (Page $record): ?string => $record->usageArea?->group_key->getLabel())->placeholder('—'),
                TextColumn::make('order')->label(__('admin.usage_areas.sort_order'))->state(static fn (Page $record): ?int => $record->usageArea?->sort_order)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                PublicationScheduleFields::statusColumn(),
                TextColumn::make('ready')->label(__('admin.pages.ready_languages'))->state(static fn (Page $record): string => $record->translations->where('is_ready', true)->pluck('locale')->sort()->implode(', ') ?: '—'),
                MissingLanguagesColumn::make(),
                TextColumn::make('updated_at')->label(__('admin.pages.updated'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('group')->label(__('admin.usage_areas.group'))->options(EnumOptions::for(UsageAreaGroup::class))
                    ->query(static fn (Builder $query, array $data): Builder => ($data['value'] ?? null) === null ? $query : $query->whereIn($query->getModel()->qualifyColumn('id'), UsageArea::query()->where('group_key', $data['value'])->select('page_id'))),
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(PublicationStatus::class)),
            ])
            ->defaultSort('id')
            ->recordActions([EditAction::make(), DiscardDraftAction::make()]);
    }

    /**
     * Only the hub and the usage area pages; the CMS pages screen lists everything else.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return $query->with(['translations', 'panelSlugs', 'usageArea'])->whereIn($query->getModel()->qualifyColumn('kind'), Page::USAGE_AREA_KINDS);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsageAreas::route('/'),
            'create' => CreateUsageArea::route('/create'),
            'edit' => EditUsageArea::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.usage_area');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.usage_areas.title');
    }

    /**
     * The form state of a usage area page: the page fields and the group card.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Page $page): array
    {
        $usage = $page->usageArea;

        return [
            ...PageResource::stateOf($page),
            'usage' => $usage instanceof UsageArea ? ['group_key' => $usage->group_key->value, 'sort_order' => $usage->sort_order] : [],
        ];
    }
}

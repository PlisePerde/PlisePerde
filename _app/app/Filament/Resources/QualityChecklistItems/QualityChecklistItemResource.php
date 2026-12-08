<?php

declare(strict_types=1);

namespace App\Filament\Resources\QualityChecklistItems;

use App\Filament\Resources\QualityChecklistItems\Pages\ManageQualityChecklistItems;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\RichTextField;
use App\Models\QualityChecklistItem;
use App\Services\Catalog\CategoryPaths;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The production quality checklist per product category (URT-18, docs/06-panels/blueprints/admin-inventory-production-shipping.md).
 * Team language only; items are switched off, never deleted.
 */
final class QualityChecklistItemResource extends Resource
{
    #[\Override]
    protected static ?string $model = QualityChecklistItem::class;

    #[\Override]
    protected static ?string $slug = 'quality-checklist-item';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('label')->label(__('admin_operations.checklist.label'))->helperText(__('admin_operations.checklist.label_hint'))->required()->maxLength(200)->columnSpanFull(),
                RichTextField::make('description')->label(__('admin_operations.checklist.description'))->helperText(__('admin_operations.checklist.description_hint'))->maxLength(500),
                Select::make('category_id')->label(__('admin_operations.checklist.category'))->placeholder(__('admin_operations.checklist.all'))
                    ->options(static fn (): array => self::categories())->searchable()->exists('categories', 'id')->helperText(__('order_ops.quality.applies_below')),
                TextInput::make('sort_order')->label(__('admin.catalog.sort_order'))->integer()->minValue(0)->maxValue(1000)->default(0)->required(),
                Toggle::make('is_active')->label(__('admin.catalog.is_active'))->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label(__('admin_operations.checklist.label'))->searchable(),
                TextColumn::make('category_id')->label(__('admin_operations.checklist.category'))->placeholder(__('admin_operations.checklist.all'))
                    ->formatStateUsing(static fn (int $state): string => self::categories()[$state] ?? '—'),
                TextColumn::make('sort_order')->label(__('admin.catalog.sort_order'))->sortable(),
                TextColumn::make('failed_recently')->label((string) __('order_ops.quality.failed', ['days' => self::FAILURE_DAYS]))
                    ->state(static fn (Model $record): string => (int) $record->getAttribute('failed_count').' / '.(int) $record->getAttribute('checked_count'))
                    ->color(static fn (Model $record): ?string => (int) $record->getAttribute('failed_count') > 0 ? 'danger' : null),
                IconColumn::make('is_active')->label(__('admin.catalog.is_active'))->boolean(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => self::withFailures($query))
            ->defaultSort('sort_order')
            ->reorderable('sort_order', static fn (): bool => self::mayReorder())
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.catalog.is_active')),
                SelectFilter::make('category')->label(__('admin_operations.checklist.category'))->attribute('category_id')->searchable()->options(static fn (): array => self::categories()),
            ])
            ->recordActions([EditAction::make()]);
    }

    private const int FAILURE_DAYS = 90;

    /**
     * How often each point was judged and how often it failed lately (AU-03), counted in the same query as the rows.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private static function withFailures(Builder $query): Builder
    {
        $results = static fn () => DB::table('production_quality_results')->selectRaw('count(*)')->whereColumn('quality_checklist_item_id', 'quality_checklist_items.id')->where('created_at', '>=', now()->subDays(self::FAILURE_DAYS));

        return $query->select('quality_checklist_items.*')->addSelect(['checked_count' => $results(), 'failed_count' => $results()->where('is_passed', false)]);
    }

    private static function mayReorder(): bool
    {
        return (bool) Auth::user()?->can('reorder', self::getModel()) || (bool) Auth::user()?->can('create', self::getModel());
    }

    public static function getPages(): array
    {
        return ['index' => ManageQualityChecklistItems::route('/')];
    }

    public static function getModelLabel(): string
    {
        return __('admin_operations.checklist.item');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin_operations.checklist.title');
    }

    /**
     * @return array<int, string>
     */
    private static function categories(): array
    {
        return app(CategoryPaths::class)->all();
    }
}

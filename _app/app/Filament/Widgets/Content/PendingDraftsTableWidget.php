<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Content;

use App\Filament\Pages\AiContent;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Products\ProductResource;
use App\Services\Ai\PendingDrafts;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Drafts waiting for approval, with the way to the screen that approves them (BM-04). Read only.
 */
final class PendingDraftsTableWidget extends TableWidget
{
    // It belongs to the AI content page only, never to the dashboard.
    #[\Override]
    protected static bool $isDiscovered = false;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return AiContent::canAccess();
    }

    public function table(Table $table): Table
    {
        abort_unless(self::canView(), 403);

        return $table
            ->heading(static fn (): string => (string) __('order_ops.ai.pending', ['count' => count(app(PendingDrafts::class)->all())]))
            ->records(static fn (): array => array_column(app(PendingDrafts::class)->all(), null, 'key'))
            ->columns([
                TextColumn::make('type')->label(__('admin_reports.seo.type'))->formatStateUsing(static fn (string $state): string => (string) __('seo_panel.report.types.'.$state)),
                TextColumn::make('name')->label(__('admin_reports.seo.name'))->url(static fn (array $record): ?string => self::editUrl($record)),
                TextColumn::make('locale')->label(__('admin_reports.seo.language'))->badge(),
            ])
            ->paginated(false)
            ->emptyStateHeading(__('order_ops.ai.no_pending'));
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private static function editUrl(array $record): ?string
    {
        $resource = $record['type'] === 'category' ? CategoryResource::class : ProductResource::class;
        $model = $resource::getModel()::query()->find($record['id']);

        return $model !== null && $resource::canEdit($model) ? $resource::getUrl('edit', ['record' => $model]) : null;
    }
}

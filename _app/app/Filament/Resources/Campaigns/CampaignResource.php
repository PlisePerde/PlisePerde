<?php

declare(strict_types=1);

namespace App\Filament\Resources\Campaigns;

use App\Enums\PromotionKind;
use App\Filament\Resources\Campaigns\Pages\CreateCampaign;
use App\Filament\Resources\Campaigns\Pages\EditCampaign;
use App\Filament\Resources\Campaigns\Pages\ListCampaigns;
use App\Filament\Resources\Coupons\PromotionFormSchema;
use App\Filament\Resources\Coupons\PromotionResultActions;
use App\Filament\Resources\Coupons\PromotionSummary;
use App\Filament\Resources\Coupons\PromotionTable;
use App\Models\Promotion;
use App\Services\Promotions\PromotionDuplicator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Override;

/**
 * Automatic campaigns: a discount that applies to every qualifying cart without a code (docs/06-panels/blueprints/admin-campaign.md).
 * They share the promotion table, the permission and the amount rules with coupons; only the kind and the missing code differ.
 */
final class CampaignResource extends Resource
{
    #[Override]
    protected static ?string $model = Promotion::class;

    #[Override]
    protected static ?string $slug = 'campaign';

    #[Override]
    protected static ?string $recordTitleAttribute = 'title';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    public static function form(Schema $schema): Schema
    {
        return PromotionFormSchema::layout($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.campaigns.name'))->searchable()->sortable()->placeholder('—')
                    ->description(static fn (Promotion $record): string => PromotionSummary::of($record)),
                PromotionTable::typeColumn(),
                TextColumn::make('usage')->label(__('campaigns.used'))->state(static fn (Promotion $record): string => $record->usage_count.' / '.($record->usage_limit ?? '—')),
                TextColumn::make('starts_at')->label(__('admin.coupons.starts'))->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('ends_at')->label(__('admin.coupons.ends'))->dateTime()->sortable()->placeholder('—'),
                PromotionTable::statusColumn(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                PromotionTable::typeFilter(),
                PromotionTable::statusFilter(),
                PromotionTable::dateFilter(),
            ])
            ->recordActions([EditAction::make(), PromotionTable::toggleAction(), PromotionResultActions::uses(), self::duplicateAction()]);
    }

    private static function duplicateAction(): Action
    {
        return Action::make('duplicate')
            ->label(__('order_ops.campaign.duplicate'))
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription(__('order_ops.campaign.duplicate_hint'))
            ->visible(static fn (): bool => (bool) Auth::user()?->can('create', Promotion::class))
            ->action(static function (Promotion $record, Action $action): void {
                abort_unless((bool) Auth::user()?->can('create', Promotion::class), 403);
                $copy = app(PromotionDuplicator::class)->duplicate($record, Auth::user());
                $action->redirect(self::getUrl('edit', ['record' => $copy]));
            });
    }

    /**
     * @return Builder<Promotion>
     */
    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return Promotion::query()->where('kind', PromotionKind::Automatic->value)->whereNull('offer_id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCampaigns::route('/'),
            'create' => CreateCampaign::route('/create'),
            'edit' => EditCampaign::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.campaign');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.campaigns.title');
    }
}

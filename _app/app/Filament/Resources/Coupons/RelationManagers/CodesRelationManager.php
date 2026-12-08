<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons\RelationManagers;

use App\Models\Promotion;
use App\Models\PromotionCode;
use App\Models\User;
use App\Services\Promotions\PromotionCodeSwitch;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * The codes of one coupon (docs/06-panels/blueprints/admin-coupon.md): which batch each came from, how often it was used, and a
 * way to stop one leaked code without closing the coupon. The list is as sensitive as its export.
 */
final class CodesRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'codes';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('order_ops.coupon_codes.title');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('view', $ownerRecord) && ($user->can('export_data') || $user->can('update', $ownerRecord));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code_key')
            ->modelLabel((string) __('model_labels.relation.coupon_code.one'))
            ->pluralModelLabel((string) __('model_labels.relation.coupon_code.many'))
            ->columns([
                TextColumn::make('code_key')->label(__('admin.coupons.code'))->searchable()->copyable(),
                TextColumn::make('batch_key')->label(__('order_ops.coupon_codes.batch'))->placeholder('—')->toggleable(),
                TextColumn::make('usage_count')->label(__('campaigns.used'))->numeric()->sortable()
                    ->description(static fn (PromotionCode $record): ?string => $record->getAttribute('usage_limit') === null ? null : (string) __('order_ops.coupon_codes.limit', ['limit' => (int) $record->getAttribute('usage_limit')])),
                TextColumn::make('is_active')->label(__('admin_common.status'))->badge()
                    ->color(static fn (bool $state): string => $state ? 'success' : 'gray')
                    ->formatStateUsing(static fn (bool $state): string => (string) __($state ? 'order_ops.coupon_codes.active' : 'order_ops.coupon_codes.inactive')),
            ])
            ->defaultSort('id')
            ->filters([TernaryFilter::make('is_active')->label(__('order_ops.coupon_codes.active'))])
            ->recordActions([
                $this->switchAction('deactivate', false)->color('danger'),
                $this->switchAction('activate', true)->color('gray'),
            ])
            ->toolbarActions([
                BulkAction::make('deactivateSelected')->label(__('order_ops.coupon_codes.deactivate_selected'))->color('danger')
                    ->visible(fn (): bool => $this->mayChange())->schema([$this->reason()])->requiresConfirmation()->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records, array $data) => $this->switchCodes(array_values(array_map(intval(...), $records->modelKeys())), false, (string) $data['reason'])),
            ]);
    }

    private function switchAction(string $name, bool $active): Action
    {
        return Action::make($name)->label(__('order_ops.coupon_codes.'.$name))
            ->visible(fn (PromotionCode $record): bool => $record->is_active !== $active && $this->mayChange())
            ->schema([$this->reason()])->requiresConfirmation()
            ->action(fn (PromotionCode $record, array $data) => $this->switchCodes([$record->id], $active, (string) $data['reason']));
    }

    private function reason(): Textarea
    {
        return Textarea::make('reason')->label(__('order_ops.coupon_codes.reason'))->required()->maxLength(500);
    }

    /**
     * @param  list<int>  $codeIds
     */
    private function switchCodes(array $codeIds, bool $active, string $reason): void
    {
        $actor = Auth::user();
        $promotion = $this->getOwnerRecord();
        abort_unless($actor instanceof User && $promotion instanceof Promotion && $this->mayChange(), 403);

        $changed = app(PromotionCodeSwitch::class)->set($promotion, $codeIds, $active, $reason, $actor);
        Notification::make()->success()->title(__('order_ops.coupon_codes.changed', ['count' => $changed]))->send();
    }

    private function mayChange(): bool
    {
        return (bool) Auth::user()?->can('update', $this->getOwnerRecord());
    }
}

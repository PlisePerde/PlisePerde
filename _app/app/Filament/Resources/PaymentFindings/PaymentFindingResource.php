<?php

declare(strict_types=1);

namespace App\Filament\Resources\PaymentFindings;

use App\Actions\Reconciliation\AcknowledgeReconciliationFinding;
use App\Data\Payments\PaymentFinding;
use App\Enums\ReconciliationStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\PaymentFindings\Pages\ListPaymentFindings;
use App\Filament\Support\WaitingQueue;
use App\Models\ReconciliationFinding;
use App\Models\User;
use App\Services\Orders\OrderNumberFormat;
use App\Services\Payments\FindingAmounts;
use App\Services\Payments\FindingReferences;
use App\Services\Payments\PaymentFindingResolution;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * The payment review queue at /admin/payment-finding/ (ODM-10, ODM-14, ODM-48; docs/06-panels/blueprints/admin-order.md §4.6).
 */
final class PaymentFindingResource extends Resource implements WaitingQueue
{
    private const array RESOLUTION_REASONS = ['corrected', 'confirmed_at_provider', 'false_alarm'];

    /** Reports whose difference means money may be wrong right now; they are read first. */
    private const array URGENT_CHECKS = [PaymentFinding::REFUND_CAPACITY, PaymentFinding::PAYMENT_EFFECTS, PaymentFinding::CALLBACK_MISMATCH];

    #[Override]
    protected static ?string $model = ReconciliationFinding::class;

    #[Override]
    protected static ?string $slug = 'payment-finding';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public static function getNavigationLabel(): string
    {
        return __('order_ops.findings.title');
    }

    public static function getModelLabel(): string
    {
        return __('order_ops.findings.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('order_ops.findings.title');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = self::waitingQuery()->count();

        return $open > 0 ? (string) $open : null;
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<ReconciliationFinding>
     */
    public static function waitingQuery(): Builder
    {
        return self::getEloquentQuery()->where('status', ReconciliationStatus::Open->value);
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    /**
     * @return Builder<ReconciliationFinding>
     */
    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return ReconciliationFinding::query()->whereIn('check_key', PaymentFinding::CHECKS)->with('order')->select('reconciliation_findings.*')
            ->addSelect(['handler_name' => DB::table('users')->select('name')->whereColumn('users.id', 'reconciliation_findings.resolved_by_user_id')->limit(1)]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('check_key')->label(__('order_ops.findings.check'))->formatStateUsing(static fn (string $state): string => (string) __('order_ops.findings.checks.'.$state)),
                TextColumn::make('provider')->label(__('order_ops.findings.provider'))->placeholder('—')
                    ->formatStateUsing(static fn (string $state): string => PaymentFinding::providerName($state)),
                TextColumn::make('order.order_number')->label(__('order_ops.findings.order'))->placeholder('—')
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('order', static fn (Builder $order): Builder => $order->whereLike('order_number', '%'.app(OrderNumberFormat::class)->searchTerm($search).'%')))
                    ->url(static fn (ReconciliationFinding $record): ?string => $record->order !== null && (bool) Auth::user()?->can('view', $record->order) ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
                TextColumn::make('subject_key')->label(__('order_ops.findings.subject'))->searchable(),
                TextColumn::make('detail')->label(__('order_ops.findings.detail'))->wrap()
                    ->description(static fn (ReconciliationFinding $record): string => (string) __('order_ops.findings.guidance.'.$record->check_key)),
                TextColumn::make('amounts')->label(__('order_ops.findings.amounts'))
                    ->state(static fn (ReconciliationFinding $record): string => app(FindingAmounts::class)->pair($record))
                    ->description(static fn (ReconciliationFinding $record): ?string => app(FindingAmounts::class)->difference($record))
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
                TextColumn::make('status')->label(__('order_ops.findings.status'))->badge()
                    ->color(static fn (ReconciliationStatus $state): string => $state->getColor())
                    ->formatStateUsing(static fn (ReconciliationStatus $state): string => (string) __('order_ops.findings.statuses.'.$state->value)),
                TextColumn::make('handler_name')->label(__('order_ops.findings.handler'))->placeholder('—')->toggleable(),
                TextColumn::make('resolution_note')->label(__('order_ops.findings.resolve_note'))->placeholder('—')->wrap()->toggleable(),
                TextColumn::make('age')->label(__('order_ops.findings.age'))->state(static fn (ReconciliationFinding $record): mixed => $record->created_at)->since(),
                TextColumn::make('created_at')->label(__('order_ops.findings.first_seen_at'))->dateTime()->sortable(),
                TextColumn::make('last_seen_at')->label(__('order_ops.findings.last_seen_at'))->dateTime()->sortable()->placeholder('—'),
                TextColumn::make('resolved_at')->label(__('order_ops.findings.resolved_at'))->dateTime()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('order_ops.findings.status'))->multiple()->default([ReconciliationStatus::Open->value, ReconciliationStatus::Acknowledged->value])
                    ->options(static fn (): array => (array) __('order_ops.findings.statuses')),
                SelectFilter::make('check_key')->label(__('order_ops.findings.check'))
                    ->options(static fn (): array => (array) __('order_ops.findings.checks')),
            ])
            ->recordActions([self::openOrderAction(), self::referenceAction(), self::acknowledgeAction(), self::resolveAction()])
            // Money at risk first, then whatever has waited longest.
            ->defaultSort(static function (Builder $query): Builder {
                $query->getQuery()->orderByRaw('case when check_key in (?, ?, ?) then 0 else 1 end', self::URGENT_CHECKS)->orderBy('id');

                return $query;
            })
            ->emptyStateHeading(__('order_ops.findings.empty'))
            ->emptyStateDescription(__('order_ops.findings.empty_description'));
    }

    public static function getPages(): array
    {
        return ['index' => ListPaymentFindings::route('/')];
    }

    private static function referenceAction(): Action
    {
        $entry = static fn (string $key): TextEntry => TextEntry::make($key)->label(__('order_payments.references.'.$key))->placeholder('—')->copyable()
            ->state(static fn (ReconciliationFinding $record): ?string => app(FindingReferences::class)->of($record)[$key]);

        return Action::make('references')
            ->label(__('order_payments.references.action'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->modalSubmitAction(false)
            ->schema([$entry('payment_id'), $entry('conversation_key'), $entry('status'), $entry('at')]);
    }

    private static function openOrderAction(): Action
    {
        return Action::make('openOrder')->label(__('order_ops.findings.open_order'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->visible(static fn (ReconciliationFinding $record): bool => $record->order !== null && (bool) Auth::user()?->can('view', $record->order))
            ->url(static fn (ReconciliationFinding $record): ?string => $record->order === null ? null : OrderResource::getUrl('view', ['record' => $record->order]));
    }

    private static function acknowledgeAction(): Action
    {
        return Action::make('acknowledge')->label(__('order_ops.findings.acknowledge'))->icon(Heroicon::OutlinedHandRaised)
            ->visible(static fn (ReconciliationFinding $record): bool => $record->status === ReconciliationStatus::Open && (bool) Auth::user()?->can('process_refund'))
            ->schema([Textarea::make('note')->label(__('order_ops.findings.acknowledge_note'))->required()->maxLength(500)])
            ->action(static function (ReconciliationFinding $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('process_refund'), 403);
                $taken = app(AcknowledgeReconciliationFinding::class)->handle($record, $actor, (string) $data['note']);
                $notification = Notification::make()->title(__($taken ? 'order_ops.findings.acknowledged' : 'order_ops.findings.already_resolved'));
                ($taken ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function resolveAction(): Action
    {
        return Action::make('resolve')
            ->label(__('order_ops.findings.resolve'))
            ->requiresConfirmation()
            ->visible(static fn (ReconciliationFinding $record): bool => $record->status !== ReconciliationStatus::Resolved && (bool) Auth::user()?->can('process_refund'))
            ->schema(static fn (ReconciliationFinding $record): array => [
                Select::make('reason')->label(__('order_ops.findings.reason'))->required()
                    ->options(static fn (): array => collect(self::RESOLUTION_REASONS)->mapWithKeys(static fn (string $reason): array => [$reason => (string) __('order_ops.findings.reasons.'.$reason)])->all()),
                Textarea::make('note')->label(__('order_ops.findings.resolve_note'))->required()->maxLength(500),
                Checkbox::make('close_as_failed')->label(__('order_ops.findings.close_as_failed'))->helperText(__('order_ops.findings.close_as_failed_help'))
                    ->visible(app(PaymentFindingResolution::class)->closableAttemptId($record) !== null),
            ])
            ->action(static function (ReconciliationFinding $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('process_refund'), 403);

                $done = app(PaymentFindingResolution::class)->resolve($record, $actor, (string) $data['note'], (bool) ($data['close_as_failed'] ?? false), (string) $data['reason']);
                $notification = Notification::make()->title(__($done ? 'order_ops.findings.resolved' : 'order_ops.findings.already_resolved'));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }
}

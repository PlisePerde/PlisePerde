<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shipments;

use App\Authorization\OrderTransitionAuthority;
use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Exceptions\Shipping\ShipmentNotAllowedException;
use App\Filament\Resources\Shipments\Pages\ListShipments;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\QueueBadge;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Filament\Support\WaitingQueue;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Shipping\ManualDelivery;
use App\Services\Shipping\ShipmentLabels;
use App\Services\Shipping\ShipmentService;
use App\Services\Shipping\ShipmentStatusFlow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Shipments: list, label download, hand-over and manual delivery (docs/06-panels/blueprints/admin-shipment.md). Every action
 * re-checks the permission inside the action; visibility alone is not authorization (Filament security docs).
 */
final class ShipmentResource extends Resource implements WaitingQueue
{
    #[\Override]
    protected static ?string $model = Shipment::class;

    #[\Override]
    protected static ?string $slug = 'shipment';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(self::waitingQuery());
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<Shipment>
     */
    public static function waitingQuery(): Builder
    {
        return Shipment::query()->whereIn('status', ShipmentQueues::PROBLEM_STATUSES);
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order')->label(__('admin.orders.number'))->state(static fn (Shipment $record): string => (string) $record->getAttribute('order_number'))
                    ->url(static fn (Shipment $record): ?string => ShipmentLinks::order($record))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'order_id', 'orders', 'order_number', $search)),
                TextColumn::make('tracking_number')->label(__('admin.shipments.tracking'))->searchable()->copyable()
                    ->url(static fn (Shipment $record): ?string => ShipmentLinks::tracking($record), shouldOpenInNewTab: true),
                TextColumn::make('carrier_code')->label(__('admin.shipments.carrier'))->formatStateUsing(static fn (string $state, Shipment $record): string => (string) ($record->getAttribute('carrier_name') ?? $state)),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => __('admin.shipments.statuses.'.$state))
                    ->color(static fn (string $state): string => ShipmentQueues::color($state)),
                TextColumn::make('shipped_at')->label(__('admin.shipments.shipped_at'))->dateTime()->sortable(),
                TextColumn::make('delivered_at')->label(__('order_ops.shipments.delivered_at'))->dateTime()->placeholder('—')->toggleable(),
                TextColumn::make('tracking_event_at')->label(__('order_ops.shipments.last_event_at'))->dateTime()->placeholder('—')->toggleable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'order_number' => RowLookup::value('orders', 'order_number', 'shipments', 'order_id'),
                'carrier_name' => DB::table('shipping_carriers')->select('name')->whereColumn('shipping_carriers.code_key', 'shipments.carrier_code'),
                'tracking_template' => DB::table('shipping_carriers')->select('tracking_url_template')->whereColumn('shipping_carriers.code_key', 'shipments.carrier_code'),
            ]))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(ShipmentStatus::class)),
            ])
            ->toolbarActions(ShipmentTools::bulkActions())
            ->recordActions([
                ViewAction::make(),
                ShipmentTools::correctTracking(),
                ShipmentTools::deliveryNote(),
                Action::make('downloadLabel')
                    ->label(__('admin.shipments.download_label'))
                    // A cancelled parcel has no label to stick on (Q-07).
                    ->visible(static fn (Shipment $record): bool => $record->status !== ShipmentStatus::Cancelled->value && (bool) Auth::user()?->can('view', $record))
                    ->action(static function (Shipment $record) {
                        $actor = Auth::user();
                        abort_unless($actor instanceof User && $actor->can('view', $record), 403);
                        $pdf = app(ShipmentLabels::class)->download($record, $actor);

                        return response()->streamDownload(static function () use ($pdf): void {
                            echo $pdf;
                        }, 'label-'.$record->public_id.'.pdf', ['Content-Type' => 'application/pdf']);
                    }),
                Action::make('handOver')
                    ->label(__('admin.shipments.hand_over'))
                    ->requiresConfirmation()
                    ->visible(static fn (Shipment $record): bool => ShipmentTools::mayHandOver($record))
                    ->action(static function (Shipment $record): void {
                        $actor = Auth::user();
                        abort_unless($actor instanceof User && $actor->can('change_order_status') && $actor->can('update', $record) && self::mayTake(OrderStatus::Packed, OrderStatus::Shipped), 403);

                        try {
                            app(ShipmentService::class)->handOver($record->public_id, $actor->id);
                        } catch (InvalidOrderTransitionException|ShipmentNotAllowedException $exception) {
                            report($exception);
                            Notification::make()->title((string) __('order_ops.actions.refused'))->danger()->send();

                            return;
                        }

                        Notification::make()->title(__('admin.shipments.updated'))->success()->send();
                    }),
                Action::make('cancelShipment')
                    ->label(__('admin_operations.shipment.cancel'))
                    ->modalDescription(__('order_ops.shipments.cancel_carrier_note'))
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(static fn (Shipment $record): bool => ShipmentStatusFlow::allows($record->status, ShipmentStatus::Cancelled->value) && self::mayChange($record))
                    ->action(static function (Shipment $record): void {
                        abort_unless(self::mayChange($record), 403);

                        try {
                            app(ShipmentService::class)->cancel($record->public_id);
                        } catch (ShipmentNotAllowedException $exception) {
                            Notification::make()->title($exception->userMessage())->danger()->send();

                            return;
                        }

                        Notification::make()->title(__('admin_operations.shipment.cancelled'))->success()->send();
                    }),
                // Parcels of a carrier without an API get their later steps from staff (KRG-26, KRG-34).
                Action::make('updateStatus')
                    ->label(__('admin_operations.shipment.update_status'))
                    ->color('gray')
                    ->visible(static fn (Shipment $record): bool => ShipmentStatusFlow::manualNext($record->status) !== [] && app(ManualDelivery::class)->allowsCarrier($record) && self::mayChange($record))
                    ->schema(static fn (Shipment $record): array => [
                        Select::make('status')->label(__('admin_operations.shipment.status'))->required()
                            ->options(collect(ShipmentStatusFlow::manualNext($record->status))->mapWithKeys(static fn (ShipmentStatus $status): array => [$status->value => $status->getLabel()])->all()),
                        Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
                    ])
                    ->action(static function (Shipment $record, array $data): void {
                        $actor = Auth::user();
                        $status = ShipmentStatus::tryFrom((string) $data['status']);
                        abort_unless($actor instanceof User && self::mayChange($record) && app(ManualDelivery::class)->allowsCarrier($record) && in_array($status, ShipmentStatusFlow::manualNext(Shipment::query()->findOrFail($record->id)->status), true), 403);

                        app(ManualDelivery::class)->recordStatus($record, $status, (string) $data['note'], $actor);
                        Notification::make()->title(__('admin.shipments.updated'))->success()->send();
                    }),
                Action::make('markDelivered')
                    ->label(__('admin.shipments.mark_delivered'))
                    ->visible(static fn (Shipment $record): bool => app(ManualDelivery::class)->isPossible($record) && (bool) Auth::user()?->can('change_order_status') && (bool) Auth::user()->can('update', $record) && self::mayTake(OrderStatus::Shipped, OrderStatus::Delivered))
                    ->schema([Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500)])
                    ->action(static function (Shipment $record, array $data): void {
                        $actor = Auth::user();
                        abort_unless($actor instanceof User && $actor->can('change_order_status') && $actor->can('update', $record) && self::mayTake(OrderStatus::Shipped, OrderStatus::Delivered), 403);
                        abort_unless(app(ManualDelivery::class)->isPossible($record), 403);

                        app(ManualDelivery::class)->confirm($record, (string) $data['note'], $actor);
                        Notification::make()->title(__('admin.shipments.updated'))->success()->send();
                    }),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ShipmentDetails::configure($schema);
    }

    private static function mayChange(Shipment $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('change_order_status') && $user->can('update', $record);
    }

    private static function mayTake(OrderStatus $from, OrderStatus $to): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && OrderTransitionAuthority::allows($actor, $from, $to);
    }

    public static function getPages(): array
    {
        return ['index' => ListShipments::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.shipment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.shipments.title');
    }
}

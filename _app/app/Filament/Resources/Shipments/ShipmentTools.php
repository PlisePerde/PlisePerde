<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shipments;

use App\Authorization\OrderTransitionAuthority;
use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Exceptions\Shipping\ShipmentNotAllowedException;
use App\Filament\Support\QueueBulkAction;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Documents\DocumentDownloads;
use App\Services\Shipping\HandOverList;
use App\Services\Shipping\ShipmentService;
use App\Services\Shipping\TrackingCorrection;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Correcting a typed tracking number and handing over the day's parcels together
 * (docs/06-panels/blueprints/admin-shipment.md, Q-04 and Q-05). Every step checks permission and state again.
 */
final class ShipmentTools
{
    /** The same characters a new shipment accepts. */
    public const string TRACKING_PATTERN = '/^[A-Za-z0-9._\-\/]+$/';

    public static function correctTracking(): Action
    {
        return Action::make('correctTracking')->label(__('order_ops.shipments.correct_tracking'))->color('gray')
            ->visible(static fn (Shipment $record): bool => self::mayChange($record) && app(TrackingCorrection::class)->isPossible($record))
            ->fillForm(static fn (Shipment $record): array => ['tracking_number' => $record->getAttribute('tracking_number'), 'tell_customer' => false])
            ->schema([
                TextInput::make('tracking_number')->label(__('admin.shipments.tracking'))->required()->maxLength(128)->regex(self::TRACKING_PATTERN),
                Textarea::make('reason')->label(__('order_ops.shipments.correction_reason'))->required()->maxLength(500),
                Toggle::make('tell_customer')->label(__('order_ops.shipments.tell_customer')),
            ])
            ->action(static function (Shipment $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayChange($record) && app(TrackingCorrection::class)->isPossible($record), 403);
                $result = app(TrackingCorrection::class)->correct($record, trim((string) $data['tracking_number']), (string) $data['reason'], (bool) $data['tell_customer'], $actor);

                $title = match (true) {
                    ! $result['changed'] => 'unchanged',
                    $result['told'] === false => 'corrected_not_told',
                    default => 'corrected',
                };
                $notification = Notification::make()->title(__('order_ops.shipments.'.$title));
                ($title === 'corrected' ? $notification->success() : $notification->warning())->send();
            });
    }

    /**
     * The delivery note of one parcel: the address shows only for `view_personal_data`, and the download is audited (DOK-39).
     */
    public static function deliveryNote(): Action
    {
        return Action::make('deliveryNote')->label(__('documents_extra.actions.delivery_note'))->color('gray')
            ->visible(static fn (Shipment $record): bool => (bool) Auth::user()?->can('view', $record))
            ->action(static function (Shipment $record): StreamedResponse {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('view', $record), 403);
                $pdf = app(DocumentDownloads::class)->deliveryNote($record, $actor);

                return response()->streamDownload(static function () use ($pdf): void {
                    echo $pdf;
                }, 'delivery-note-'.$record->public_id.'.pdf', ['Content-Type' => 'application/pdf']);
            });
    }

    /**
     * @return list<BulkAction>
     */
    public static function bulkActions(): array
    {
        return [
            QueueBulkAction::make(
                'handOverSelected',
                static fn (Model $record): bool => $record instanceof Shipment && self::mayHandOver($record),
                static function (Model $record): void {
                    assert($record instanceof Shipment);
                    app(ShipmentService::class)->handOver($record->public_id, (int) Auth::id());
                },
                static fn (): bool => self::mayTakeParcels(),
                ShipmentNotAllowedException::class,
            )->label(__('order_ops.shipments.hand_over_selected')),
            BulkAction::make('handOverList')->label(__('order_ops.shipments.hand_over_list'))->deselectRecordsAfterCompletion()
                ->action(static function (Collection $records): StreamedResponse {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $actor->can('viewAny', Shipment::class), 403);
                    $csv = app(HandOverList::class)->csv(array_values($records->map(static fn (mixed $record): int => $record instanceof Shipment ? $record->id : 0)->all()));

                    return response()->streamDownload(static function () use ($csv): void {
                        echo $csv;
                    }, __('order_ops.shipments.list_file').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
        ];
    }

    public static function mayHandOver(Shipment $record): bool
    {
        return $record->status === ShipmentStatus::Created->value && self::mayChange($record) && self::mayTakeParcels();
    }

    private static function mayTakeParcels(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can('change_order_status') && OrderTransitionAuthority::allows($actor, OrderStatus::Packed, OrderStatus::Shipped);
    }

    private static function mayChange(Shipment $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('change_order_status') && $user->can('update', $record);
    }
}

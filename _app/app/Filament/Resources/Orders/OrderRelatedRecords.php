<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders;

use App\Enums\MessageLogStatus;
use App\Enums\ProductionJobStatus;
use App\Enums\ShipmentStatus;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\MessageLogs\MessageLogResource;
use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Filament\Resources\Shipments\ShipmentResource;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\MessageLog;
use App\Models\Order;
use App\Models\ProductionJob;
use App\Models\ReturnRequest;
use App\Models\ServiceRequest;
use App\Models\Shipment;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

/**
 * The records that hang on an order, each with its number, state and, where the viewer may open it, its page. A kind the
 * viewer may not list is left out altogether. One query per kind.
 */
final class OrderRelatedRecords
{
    private const int LIMIT = 50;

    /** The last characters of a public id are enough to tell two records apart on screen. */
    private const int SHORT_ID = 8;

    /**
     * @return list<array{kind: string, number: string, status: string, url: string|null}>
     */
    public static function of(Order $order): array
    {
        return [
            ...self::rows($order, Invoice::class, InvoiceResource::class, 'invoice', static fn (Model $invoice): array => [(string) ($invoice->getAttribute('document_number') ?? '—'), (string) __('admin.invoices.statuses.'.self::value($invoice))]),
            ...self::rows($order, Shipment::class, ShipmentResource::class, 'shipment', static fn (Model $shipment): array => [(string) ($shipment->getAttribute('tracking_number') ?? '—'), ShipmentStatus::tryFrom(self::value($shipment))?->getLabel() ?? self::value($shipment)]),
            ...self::rows($order, ProductionJob::class, ProductionJobResource::class, 'production', static fn (Model $job): array => [self::shortId($job), ProductionJobStatus::tryFrom(self::value($job))?->getLabel() ?? self::value($job)]),
            ...self::rows($order, Appointment::class, AppointmentResource::class, 'appointment', static fn (Model $visit): array => [(string) __('mail.appointment.kind.'.$visit->getAttribute('kind')), (string) __('admin.appointments.statuses.'.self::value($visit))]),
            ...self::rows($order, ReturnRequest::class, ReturnRequestResource::class, 'return', static fn (Model $return): array => [self::shortId($return), (string) __('customer.returns.statuses.'.self::value($return))]),
            ...self::rows($order, MessageLog::class, MessageLogResource::class, 'message', static fn (Model $message): array => [self::templateLabel((string) $message->getAttribute('template_key')), MessageLogStatus::tryFrom(self::value($message))?->getLabel() ?? self::value($message)]),
            ...self::rows($order, ServiceRequest::class, ServiceRequestResource::class, 'service', static fn (Model $request): array => [self::shortId($request), (string) __('customer.service.statuses.'.self::value($request))]),
        ];
    }

    /**
     * @param  class-string<Model>  $model
     * @param  class-string<resource>  $resource
     * @param  callable(Model): array{string, string}  $describe
     * @return list<array{kind: string, number: string, status: string, url: string|null}>
     */
    private static function rows(Order $order, string $model, string $resource, string $kind, callable $describe): array
    {
        if (! $resource::canViewAny()) {
            return [];
        }

        $rows = [];

        foreach ($model::query()->whereIn('order_id', [$order->id])->orderBy('id')->limit(self::LIMIT)->get() as $record) {
            [$number, $status] = $describe($record);
            $url = match (true) {
                $resource::hasPage('view') => $resource::canView($record) ? $resource::getUrl('view', ['record' => $record]) : null,
                // A list without a record page opens searched for this order.
                default => $resource::getUrl('index', ['search' => $order->order_number]),
            };
            $rows[] = ['kind' => (string) __('order_payments.related.'.$kind), 'number' => $number, 'status' => $status, 'url' => $url];
        }

        return $rows;
    }

    /**
     * The sent message's template by its name; a key without a name is shown as it is.
     */
    private static function templateLabel(string $templateKey): string
    {
        foreach (['order_ops.preview.channel_names.', 'mail_templates.'] as $group) {
            if (trans()->has($group.$templateKey)) {
                return (string) __($group.$templateKey);
            }
        }

        return $templateKey;
    }

    private static function value(Model $record): string
    {
        $status = $record->getAttribute('status');

        return $status instanceof \BackedEnum ? (string) $status->value : (string) $status;
    }

    private static function shortId(Model $record): string
    {
        return substr((string) $record->getAttribute('public_id'), -self::SHORT_ID);
    }
}

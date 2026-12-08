<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\InvoiceStatus;
use App\Enums\ReturnStatus;
use App\Filament\Resources\CashOnDelivery\CashOnDeliveryResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\DealerApplications\DealerApplicationResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\IysErrors\IysErrorResource;
use App\Filament\Resources\MaterialShortages\MaterialShortageResource;
use App\Filament\Resources\PaymentFindings\PaymentFindingResource;
use App\Filament\Resources\PrivacyRequests\PrivacyRequestResource;
use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use App\Filament\Resources\ServiceRequests\ServiceRequestQueues;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Filament\Resources\Shipments\ShipmentQueues;
use App\Filament\Resources\Shipments\ShipmentResource;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The lists that wait for staff. The count of each is the one its menu badge shows, so the dashboard and the menu never
 * disagree; the link opens the list narrowed to that work.
 */
final class WorkQueues
{
    /**
     * Only the queues the signed-in member may open and that hold something.
     *
     * @return list<array{key: string, count: int, color: string, url: string, oldest_days: int}>
     */
    public function waiting(): array
    {
        $waiting = [];

        foreach ($this->definitions() as $key => [$resource, $parameters, $color]) {
            if (! $resource::canViewAny()) {
                continue;
            }

            $count = (int) $resource::getNavigationBadge();

            if ($count > 0) {
                $waiting[] = ['key' => $key, 'count' => $count, 'color' => $color, 'url' => $resource::getUrl('index', $parameters), 'oldest_days' => $this->oldestDays($resource::waitingQuery())];
            }
        }

        return $waiting;
    }

    /**
     * Whole days since the oldest waiting record was created: the count alone hides a queue that has been stuck for weeks.
     *
     * @param  Builder<Model>  $waiting
     */
    private function oldestDays(Builder $waiting): int
    {
        $oldest = $waiting->min($waiting->getModel()->qualifyColumn('created_at'));

        return $oldest === null ? 0 : max(0, (int) Carbon::parse((string) $oldest, 'UTC')->diffInDays(now(), true));
    }

    /**
     * @return array<string, array{class-string<resource&WaitingQueue>, array<string, mixed>, string}> key => resource, list address, colour
     */
    private function definitions(): array
    {
        $status = static fn (string $value): array => ['filters' => ['status' => ['value' => $value]]];

        return [
            'payment_findings' => [PaymentFindingResource::class, [], 'danger'],
            'invoices' => [InvoiceResource::class, $status(InvoiceStatus::Failed->value), 'danger'],
            'privacy' => [PrivacyRequestResource::class, [], 'danger'],
            'shipments' => [ShipmentResource::class, ['tab' => ShipmentQueues::PROBLEM], 'danger'],
            'iys' => [IysErrorResource::class, [], 'danger'],
            'returns' => [ReturnRequestResource::class, $status(ReturnStatus::Requested->value), 'warning'],
            'cash_on_delivery' => [CashOnDeliveryResource::class, ['tab' => 'confirm'], 'warning'],
            'shortages' => [MaterialShortageResource::class, [], 'warning'],
            'service_requests' => [ServiceRequestResource::class, ['tab' => ServiceRequestQueues::ATTENTION], 'warning'],
            'contact_messages' => [ContactMessageResource::class, $status('new'), 'info'],
            'dealer_applications' => [DealerApplicationResource::class, $status('new'), 'info'],
        ];
    }
}

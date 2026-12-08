<?php

declare(strict_types=1);

namespace App\Services\Service;

use App\Exceptions\Service\ServiceRequestException;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Warranty\WarrantyRegistry;
use Illuminate\Support\Facades\DB;

/**
 * The exception to "a replaced part does not start a new warranty" (IAD-68): staff give one part of the requested line another
 * end date for this case, with a reason; the register keeps both the registered and the given date.
 */
final readonly class ServiceWarrantyOverride
{
    public function __construct(private WarrantyRegistry $registry, private AuditLogger $audit) {}

    /**
     * @return array<string, string> component key => component name, of the requested line's registered terms
     */
    public function components(ServiceRequest $request): array
    {
        $order = Order::query()->find($request->order_id);

        if ($order instanceof Order) {
            $this->registry->register($order);
        }

        return DB::table('warranty_registrations')->where('order_item_id', $request->order_item_id)->orderBy('component_key')->pluck('component_key')
            ->mapWithKeys(static fn (mixed $key): array => [(string) $key => (string) __('documents.components.'.$key)])->all();
    }

    public function set(ServiceRequest $request, string $component, string $endDate, string $note, User $actor): void
    {
        $row = DB::table('warranty_registrations')->where('order_item_id', $request->order_item_id)->where('component_key', $component)->first(['id', 'start_date', 'end_date']);

        if ($row === null || trim($note) === '' || $endDate <= substr((string) $row->start_date, 0, 10)) {
            throw ServiceRequestException::notAllowed($request->status, 'warranty_end');
        }

        DB::table('warranty_registrations')->where('id', $row->id)->update(['override_end_date' => $endDate, 'override_note' => trim($note), 'override_by_user_id' => $actor->id]);
        $this->audit->record('service_request', 'warranty_end_overridden', 'Warranty end date set for a request', ['request' => $request->public_id, 'component' => $component, 'from' => substr((string) $row->end_date, 0, 10), 'to' => $endDate, 'note' => trim($note)], $request, $actor);
    }
}

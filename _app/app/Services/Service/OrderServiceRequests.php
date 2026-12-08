<?php

declare(strict_types=1);

namespace App\Services\Service;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What the service panel of the order page reads about one order: its contact, its lines and its service requests with the
 * messages the customer may see (never internal notes, IAD-76). Every read is scoped to the order the page already checked.
 */
final readonly class OrderServiceRequests
{
    private const int SHOWN = 20;

    public function __construct(private ServicePaidWork $paidWork) {}

    /**
     * @return array{name: string, phone: string} the order's contact, to prefill the form
     */
    public function contact(int $orderId): array
    {
        $contact = DB::table('order_contacts')->where('order_id', $orderId)->first(['first_name', 'last_name', 'phone']);

        return ['name' => $contact === null ? '' : trim($contact->first_name.' '.$contact->last_name), 'phone' => (string) ($contact->phone ?? '')];
    }

    public function contactEmail(int $orderId): ?string
    {
        $email = DB::table('order_contacts')->where('order_id', $orderId)->value('email');

        return is_string($email) ? $email : null;
    }

    /**
     * @return array<int, string> order item id => title
     */
    public function lineTitles(int $orderId): array
    {
        return DB::table('order_items')->where('order_id', $orderId)->orderBy('line_no')->pluck('product_title_snapshot', 'id')->map(strval(...))->all();
    }

    public function belongsToOrder(string $publicId, int $orderId): bool
    {
        return DB::table('service_requests')->where('public_id', $publicId)->where('order_id', $orderId)->exists();
    }

    /**
     * @return list<array{id: string, fault: string, status: string, messages: list<string>, offer: string|null, can_decide: bool, decision: string|null, can_reply: bool}>
     */
    public function recent(int $orderId): array
    {
        return array_values(DB::table('service_requests')->where('order_id', $orderId)->orderByDesc('id')->limit(self::SHOWN)->get()
            ->map(fn (stdClass $row): array => [
                'id' => (string) $row->public_id,
                'fault' => (string) __('customer.service.faults.'.$row->fault_type_key),
                'status' => (string) __('customer.service.statuses.'.$row->status),
                'messages' => $this->messages((int) $row->id),
                'offer' => $row->paid_work_offered_at === null ? null : $this->paidWork->offerText((string) $row->public_id, app()->getLocale()),
                'can_decide' => $this->paidWork->isOpen($row),
                'decision' => $row->paid_work_decision === null ? null : (string) __('returns.paid_work.'.$row->paid_work_decision.'_state'),
                'can_reply' => $row->status !== 'closed',
            ])->all());
    }

    /**
     * @return list<string>
     */
    private function messages(int $requestId): array
    {
        return array_values(DB::table('activity_log')->where('log_name', 'service_request')->where('subject_type', 'service_request')->where('subject_id', $requestId)->where('description', 'service_request.message')->orderBy('id')->pluck('properties')
            ->map(static function (mixed $json): string {
                $properties = (array) json_decode((string) $json, true);

                return __('customer.service.from_'.($properties['from'] ?? 'staff')).': '.($properties['body'] ?? '');
            })->all());
    }
}

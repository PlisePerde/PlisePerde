<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Models\Customer;
use App\Services\Localization\ShopClock;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Everything that happened with one customer in one list, newest first (V-02): orders, visits, messages, returns, service
 * requests, invoices (through their orders), data-protection requests, reviews, questions and staff notes. Only the kinds the caller names are read,
 * so the screen passes the kinds its viewer may see. Read only.
 *
 * @phpstan-type TimelineRow array{moment: string, at: string, kind: string, text: string, actor: string, id: int}
 */
final readonly class CustomerTimeline
{
    public const array KINDS = ['order', 'appointment', 'message', 'return', 'service', 'invoice', 'privacy', 'review', 'store_review', 'question', 'note'];

    public function __construct(private ShopClock $clock) {}

    /**
     * @param  list<string>  $kinds
     * @return list<TimelineRow>
     */
    public function of(Customer $customer, array $kinds, int $limit): array
    {
        $rows = [];

        foreach (array_intersect(self::KINDS, $kinds) as $kind) {
            array_push($rows, ...$this->rows($kind, $customer, $limit));
        }

        usort($rows, static fn (array $one, array $other): int => [$other['moment'], $other['id']] <=> [$one['moment'], $one['id']]);

        return array_slice($rows, 0, $limit);
    }

    /**
     * @return list<TimelineRow>
     */
    private function rows(string $kind, Customer $customer, int $limit): array
    {
        $customerText = (string) __('content_followups.timeline.customer');
        $system = (string) __('content_followups.timeline.system');
        $read = fn (Builder $query, string $moment, \Closure $text, ?\Closure $actor = null, string $owner = 'x.user_id'): array => array_values($query->where($owner, $customer->id)->orderByDesc('x.id')->limit($limit)->get()
            ->map(fn (stdClass $row): array => [
                'moment' => (string) $row->{$moment}, 'at' => $this->clock->panelDateTime($row->{$moment}.' UTC'), 'kind' => $kind, 'text' => $text($row),
                'actor' => $actor instanceof \Closure ? $actor($row) : $customerText, 'id' => (int) $row->id,
            ])->all());

        return match ($kind) {
            'order' => $read(DB::table('orders as x')->select(['x.id', 'x.order_number', 'x.status', 'x.created_at']), 'created_at', static fn (stdClass $row): string => $row->order_number.' · '.__('admin.orders.statuses.'.$row->status)),
            'appointment' => $read(DB::table('appointments as x')->select(['x.id', 'x.kind', 'x.status', 'x.created_at']), 'created_at', static fn (stdClass $row): string => __('mail.appointment.kind.'.$row->kind).' · '.__('admin.appointments.statuses.'.$row->status)),
            'message' => $read(DB::table('message_logs as x')->select(['x.id', 'x.template_key', 'x.channel', 'x.queued_at']), 'queued_at', fn (stdClass $row): string => $this->templateName((string) $row->template_key).' · '.$row->channel, static fn (): string => $system),
            'return' => $read(DB::table('returns as x')->join('orders as o', 'o.id', '=', 'x.order_id')->select(['x.id', 'x.status', 'x.requested_at', 'o.order_number']), 'requested_at', static fn (stdClass $row): string => $row->order_number.' · '.__('customer.returns.statuses.'.$row->status)),
            'service' => $read(DB::table('service_requests as x')->select(['x.id', 'x.status', 'x.fault_type_key', 'x.created_at']), 'created_at', static fn (stdClass $row): string => __('customer.service.faults.'.$row->fault_type_key).' · '.__('customer.service.statuses.'.$row->status)),
            'invoice' => $read(DB::table('invoices as x')->join('orders as o', 'o.id', '=', 'x.order_id')->select(['x.id', 'x.kind', 'x.status', 'x.document_number', 'x.created_at', 'o.order_number']), 'created_at', static fn (stdClass $row): string => ($row->document_number ?? $row->order_number).' · '.__('admin.invoices.kinds.'.$row->kind).' · '.__('admin.invoices.statuses.'.$row->status), static fn (): string => $system, 'o.user_id'),
            'privacy' => $read(DB::table('privacy_requests as x')->select(['x.id', 'x.kind', 'x.status', 'x.created_at']), 'created_at', static fn (stdClass $row): string => __('privacy_admin.kinds.'.$row->kind).' · '.__('privacy_admin.statuses.'.$row->status)),
            'review' => $read(DB::table('reviews as x')->select(['x.id', 'x.rating', 'x.status', 'x.created_at']), 'created_at', static fn (stdClass $row): string => str_repeat('★', (int) $row->rating).' · '.__('customer.reviews.statuses.'.$row->status)),
            'store_review' => $read(DB::table('store_reviews as x')->select(['x.id', 'x.rating', 'x.status', 'x.created_at']), 'created_at', static fn (stdClass $row): string => str_repeat('★', (int) $row->rating).' · '.__('customer.reviews.statuses.'.$row->status)),
            'question' => $read(DB::table('product_questions as x')->select(['x.id', 'x.question', 'x.created_at']), 'created_at', static fn (stdClass $row): string => mb_strimwidth((string) $row->question, 0, 120, '…')),
            'note' => $read(DB::table('customer_notes as x')->leftJoin('users as author', 'author.id', '=', 'x.author_user_id')->select(['x.id', 'x.body', 'x.created_at', 'author.name']), 'created_at', static fn (stdClass $row): string => (string) $row->body, static fn (stdClass $row): string => (string) ($row->name ?? $system)),
            default => [],
        };
    }

    private function templateName(string $key): string
    {
        return trans()->has('mail_templates.'.$key) ? (string) __('mail_templates.'.$key) : $key;
    }
}

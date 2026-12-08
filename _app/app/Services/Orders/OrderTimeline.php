<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\MessageChannel;
use App\Enums\OrderActor;
use App\Enums\OrderTransitionReason;
use App\Models\Order;
use App\Models\OrderNote;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * Everything that happened to an order in one list, oldest first: status changes, internal notes, money that moved,
 * documents and messages, each with who did it (docs/06-panels/blueprints/admin-order.md, M-07). Read only.
 *
 * @phpstan-type TimelineRow array{moment: string, at: string, kind: string, text: string, actor: string, note: string|null}
 */
final readonly class OrderTimeline
{
    private const array MONEY_KINDS = ['capture', 'refund', 'void'];

    public function __construct(private ShopClock $clock, private MoneyFormatter $money) {}

    /**
     * @param  bool  $withMoney  payment amounts are listed only for viewers who may see prices
     * @return list<array{at: string, kind: string, text: string, actor: string, note: string|null}>
     */
    public function of(Order $order, bool $withMoney): array
    {
        $rows = [
            ...$this->statuses($order->id),
            ...$this->notes($order->id),
            ...($withMoney ? $this->payments($order) : []),
            ...$this->invoices($order->id),
            ...$this->messages($order->id),
        ];
        usort($rows, static fn (array $one, array $other): int => $one['moment'] <=> $other['moment']);

        return array_map(static fn (array $row): array => ['at' => $row['at'], 'kind' => $row['kind'], 'text' => $row['text'], 'actor' => $row['actor'], 'note' => $row['note']], $rows);
    }

    /**
     * @return list<TimelineRow>
     */
    private function statuses(int $orderId): array
    {
        $rows = DB::table('order_status_history as h')->leftJoin('users as u', 'u.id', '=', 'h.actor_user_id')->where('h.order_id', $orderId)->orderBy('h.id')
            ->get(['h.to_status', 'h.reason_code', 'h.note', 'h.actor_type', 'h.occurred_at', 'u.name']);

        return array_values($rows->map(fn (object $row): array => $this->row(
            (string) $row->occurred_at,
            'status',
            __('admin.orders.statuses.'.$row->to_status).' · '.OrderTransitionReason::label((string) $row->reason_code),
            $this->actor($row->name, (string) $row->actor_type),
            $row->note === null ? null : (string) $row->note,
        ))->all());
    }

    /**
     * @return list<TimelineRow>
     */
    private function notes(int $orderId): array
    {
        $rows = DB::table('order_notes as n')->leftJoin('users as u', 'u.id', '=', 'n.author_user_id')->where('n.order_id', $orderId)->where('n.visibility', OrderNote::INTERNAL)->orderBy('n.id')
            ->get(['n.body', 'n.created_at', 'u.name']);

        return array_values($rows->map(fn (object $row): array => $this->row((string) $row->created_at, 'note', (string) $row->body, $this->actor($row->name, OrderActor::System->value), null))->all());
    }

    /**
     * @return list<TimelineRow>
     */
    private function payments(Order $order): array
    {
        $rows = DB::table('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')->where('a.order_id', $order->id)
            ->where('o.status', 'succeeded')->whereIn('o.kind', self::MONEY_KINDS)->orderBy('o.id')->get(['o.kind', 'o.amount_minor', 'o.resolved_at', 'o.created_at']);

        return array_values($rows->map(fn (object $row): array => $this->row(
            (string) ($row->resolved_at ?? $row->created_at),
            'payment',
            __('order_ops.timeline.operations.'.$row->kind).' · '.$this->money->formatMinor((int) $row->amount_minor, $order->currency_code, app()->getLocale()),
            (string) __('order_ops.timeline.system'),
            null,
        ))->all());
    }

    /**
     * @return list<TimelineRow>
     */
    private function invoices(int $orderId): array
    {
        $rows = DB::table('invoices')->where('order_id', $orderId)->whereNotNull('issued_at')->orderBy('id')->get(['kind', 'document_number', 'issued_at']);

        return array_values($rows->map(fn (object $row): array => $this->row((string) $row->issued_at, 'document', __('admin.invoices.kinds.'.$row->kind).' · '.($row->document_number ?? '—'), (string) __('order_ops.timeline.system'), null))->all());
    }

    /**
     * @return list<TimelineRow>
     */
    private function messages(int $orderId): array
    {
        $rows = DB::table('message_logs')->where('order_id', $orderId)->whereNotNull('sent_at')->orderBy('id')->get(['template_key', 'channel', 'sent_at']);

        return array_values($rows->map(fn (object $row): array => $this->row(
            (string) $row->sent_at,
            'message',
            $this->templateName((string) $row->template_key).' · '.(MessageChannel::tryFrom((string) $row->channel)?->getLabel() ?? $row->channel),
            (string) __('order_ops.timeline.system'),
            null,
        ))->all());
    }

    /**
     * A template by its name; a key without a name is shown as it is.
     */
    private function templateName(string $templateKey): string
    {
        foreach (['mail_templates.', 'order_ops.preview.channel_names.'] as $group) {
            if (trans()->has($group.$templateKey)) {
                return (string) __($group.$templateKey);
            }
        }

        return $templateKey;
    }

    /**
     * A person's name when one is on record; otherwise who kind of actor it was.
     */
    private function actor(?string $name, string $type): string
    {
        return $name ?? (string) __('order_ops.timeline.actors.'.(OrderActor::tryFrom($type)->value ?? OrderActor::System->value));
    }

    /**
     * @return TimelineRow
     */
    private function row(string $utc, string $kind, string $text, string $actor, ?string $note): array
    {
        return ['moment' => $utc, 'at' => $this->clock->panelDateTime($utc.' UTC'), 'kind' => (string) __('order_ops.timeline.kinds.'.$kind), 'text' => $text, 'actor' => $actor, 'note' => $note];
    }
}

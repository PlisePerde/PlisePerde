<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\AppointmentStatus;
use App\Enums\ProductType;
use App\Enums\ReturnServiceDecision;
use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The services bought with the returned goods (IAD-41): one that was not performed is paid back; for a performed one staff
 * decide, with a written reason. The decision adds the service line to the return, which carries its money into the refund.
 */
final readonly class ReturnServiceLines
{
    /** Appointment kinds that perform a paid service. */
    private const array SERVICE_VISITS = ['installation', 'measurement'];

    public function __construct(private AuditLogger $audit) {}

    /**
     * The order's service lines this inspected return has not decided yet and no other request holds.
     *
     * @return array<int, string> order_item_id => title
     */
    public function undecided(string $returnPublicId): array
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->first(['id', 'order_id', 'status']);

        if ($return === null || $return->status !== ReturnStatus::Inspected->value) {
            return [];
        }

        return DB::table('order_items as i')->where('i.order_id', $return->order_id)->where('i.item_kind', ProductType::Service->value)
            ->whereNotExists(static fn (Builder $query): Builder => $query->from('return_items as ri')->join('returns as r', 'r.id', '=', 'ri.return_id')->whereColumn('ri.order_item_id', 'i.id')
                ->whereNotIn('r.status', [ReturnStatus::Rejected->value, ReturnStatus::CancelledByCustomer->value]))
            ->orderBy('i.line_no')->pluck('i.product_title_snapshot', 'i.id')->map(strval(...))->all();
    }

    public function wasPerformed(int $orderId): bool
    {
        return DB::table('appointments')->where('order_id', $orderId)->whereIn('kind', self::SERVICE_VISITS)->where('status', AppointmentStatus::Completed->value)->exists();
    }

    public function decide(string $returnPublicId, int $orderItemId, ReturnServiceDecision $decision, ?string $note, ?int $actorId): void
    {
        DB::transaction(function () use ($returnPublicId, $orderItemId, $decision, $note, $actorId): void {
            $return = DB::table('returns')->where('public_id', $returnPublicId)->lockForUpdate()->firstOrFail();

            if (! array_key_exists($orderItemId, $this->undecided($returnPublicId))) {
                throw ReturnRequestException::serviceDecisionNotAllowed();
            }

            $performed = $this->wasPerformed((int) $return->order_id);

            $keepsWithoutConsent = $decision === ReturnServiceDecision::Keep && ! app(ServiceEarlyStart::class)->consented((int) $return->order_id);

            if ((! $performed && $decision === ReturnServiceDecision::Keep) || ($performed && trim((string) $note) === '') || $keepsWithoutConsent) {
                throw ReturnRequestException::serviceDecisionNotAllowed();
            }

            $quantity = (int) DB::table('order_items')->where('id', $orderItemId)->value('quantity');
            DB::table('return_items')->insert(['return_id' => $return->id, 'order_id' => $return->order_id, 'order_item_id' => $orderItemId, 'quantity' => $quantity, 'service_decision' => $decision->value, 'service_decision_note' => trim((string) $note) === '' ? null : trim((string) $note)]);
            $this->audit->record('returns', 'service_decided', 'Service line decided with a return', ['return' => $returnPublicId, 'order_item_id' => $orderItemId, 'decision' => $decision->value, 'performed' => $performed], null, $actorId === null ? null : User::query()->find($actorId));
        });
    }
}

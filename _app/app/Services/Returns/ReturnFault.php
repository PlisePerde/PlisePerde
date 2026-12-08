<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\AppointmentKind;
use App\Enums\AppointmentStatus;
use App\Enums\ReturnReason;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Whether a return is the shop's fault (IAD-58): the reasons that are always its fault, and a wrong size on lines that were cut
 * to the team's own on-site measurement, which counts as defective performance (IAD-09, HZM-14).
 */
final readonly class ReturnFault
{
    public function isSellers(int $returnId, string $reason): bool
    {
        $why = ReturnReason::tryFrom($reason);

        if ($why === null) {
            return false;
        }

        return $why->isSellerFault() || ($why === ReturnReason::WrongSize && $this->everyLineMeasuredByTheTeam($returnId));
    }

    private function everyLineMeasuredByTheTeam(int $returnId): bool
    {
        $lines = DB::table('return_items')->where('return_id', $returnId)->pluck('order_item_id');

        if ($lines->isEmpty()) {
            return false;
        }

        // Recording the sizes is what completes a measurement visit, so the team's size is on every made-to-measure line of such an order.
        $measured = DB::table('order_items as i')->where('i.item_kind', 'made_to_measure')->whereIn('i.id', $lines)
            ->whereExists(static fn (Builder $visit) => $visit->selectRaw('1')->from('appointments as a')->whereColumn('a.order_id', 'i.order_id')->where('a.kind', AppointmentKind::Measurement->value)->where('a.status', AppointmentStatus::Completed->value))
            ->count();

        return $measured === $lines->count();
    }
}

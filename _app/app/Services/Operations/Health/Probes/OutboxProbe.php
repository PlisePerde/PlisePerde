<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;
use App\Services\Outbox\OutboxRelay;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * M6: rows that used up every attempt are never claimed again, and rows that are due but unpublished for too long mean the
 * relay or its queue has stopped. Without these probes invoices and customer mails would be lost or stuck silently.
 */
final class OutboxProbe implements HealthProbe
{
    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        $findings = [];
        $dead = DB::table('outbox_messages')->whereNull('published_at')->where('attempt_count', '>=', OutboxRelay::MAX_ATTEMPTS)->count();

        if ($dead > 0) {
            $findings[] = new HealthFinding(HealthFinding::P2, 'M6', $dead.' outbox message(s) failed every attempt and will not be retried.');
        }

        $oldestDue = DB::table('outbox_messages')->whereNull('published_at')->where('attempt_count', '<', OutboxRelay::MAX_ATTEMPTS)
            ->where('available_at', '<=', now())->min('available_at');

        if ($oldestDue === null) {
            return $findings;
        }

        $age = (int) Carbon::parse((string) $oldestDue)->diffInMinutes(now(), true);
        $finding = Threshold::above('outbox_minutes')->judge($age, 'M6', HealthFinding::P2, 'The oldest due outbox message has waited :value minutes (over :limit).');

        return $finding instanceof HealthFinding ? [...$findings, $finding] : $findings;
    }
}

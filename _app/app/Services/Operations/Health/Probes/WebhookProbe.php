<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * M7: age of the oldest accepted webhook that has no result yet, in the payment inbox and the general inbox.
 */
final class WebhookProbe implements HealthProbe
{
    private const array TABLES = ['payment_webhook_events', 'webhook_events'];

    private const array UNPROCESSED = ['received', 'processing', 'failed'];

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        $oldest = null;

        foreach (self::TABLES as $table) {
            $received = DB::table($table)->whereIn('status', self::UNPROCESSED)->min('received_at');

            if ($received !== null && ($oldest === null || (string) $received < $oldest)) {
                $oldest = (string) $received;
            }
        }

        if ($oldest === null) {
            return [];
        }

        $finding = Threshold::above('webhook_minutes')->judge((int) Carbon::parse($oldest)->diffInMinutes(now(), true), 'M7', HealthFinding::P1, 'The oldest unprocessed webhook has waited :value minutes (limit :limit).');

        return $finding instanceof HealthFinding ? [$finding] : [];
    }
}

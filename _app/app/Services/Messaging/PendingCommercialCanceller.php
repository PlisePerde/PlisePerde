<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Services\Identity\EmailKey;
use Illuminate\Support\Facades\DB;

/**
 * After a commercial permission is withdrawn, everything commercial still waiting for that recipient is cancelled (IYS-07, AC-LEG-08):
 * the open abandoned-checkout series stops and its unsent steps become "cancelled". A message that is already on its way
 * is stopped by the gate at send time, which reads the new withdrawal row.
 */
final class PendingCommercialCanceller
{
    private const string REASON = 'consent_withdrawn';

    private const int CHUNK = 200;

    public function cancel(string $recipientKey, string $channel): int
    {
        if ($channel !== 'email') {
            return $this->cancelPhoneSteps($recipientKey, $channel);
        }

        $cancelled = 0;

        // The indexed canonical address narrows the series to this recipient; EmailKey has the last word.
        DB::table('abandoned_checkouts')->where('contact_email_key', $recipientKey)->where('status', 'open')->orderBy('id')
            ->chunkById(self::CHUNK, function ($rows) use ($recipientKey, &$cancelled): void {
                $matching = $rows->filter(static fn (object $row): bool => EmailKey::of((string) $row->contact_email) === $recipientKey);

                if ($matching->isEmpty()) {
                    return;
                }

                DB::table('abandoned_checkouts')->whereIn('id', $matching->pluck('id'))->update(['status' => 'opted_out', 'updated_at' => now()]);
                $cancelled += DB::table('automation_runs')->whereIn('cart_id', $matching->pluck('cart_id'))->where('status', 'scheduled')
                    ->update(['status' => 'cancelled', 'skip_reason' => self::REASON, 'executed_at' => now()]);
                $cancelled += $matching->count();
            });

        return $cancelled;
    }

    /**
     * A refused number: only the steps still waiting on that channel end; the series may go on through another channel the
     * person still allows, where the consent gate decides again.
     */
    private function cancelPhoneSteps(string $recipientKey, string $channel): int
    {
        $carts = DB::table('abandoned_checkouts')->where('contact_phone', $recipientKey)->where('status', 'open')->select('cart_id');

        return DB::table('automation_runs')->whereIn('cart_id', $carts)->where('channel', $channel)->where('status', 'scheduled')
            ->update(['status' => 'cancelled', 'skip_reason' => self::REASON, 'executed_at' => now()]);
    }
}

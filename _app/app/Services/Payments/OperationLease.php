<?php

declare(strict_types=1);

namespace App\Services\Payments;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A time-limited claim on a payment operation while a provider is being asked about it (SPY-03, ODM-07): a second worker (a double
 * click, the reconciler running beside a request) finds the operation claimed and leaves it alone. A claim of a dead process
 * simply runs out.
 */
final class OperationLease
{
    /**
     * @return string|null the lease token, null while somebody else holds the operation
     */
    public function claim(int $operationId): ?string
    {
        $token = (string) Str::ulid();
        $claimed = DB::table('payment_operations')->where('id', $operationId)
            ->where(static fn ($query) => $query->whereNull('lease_expires_at')->orWhere('lease_expires_at', '<', now()))
            ->update(['lease_token' => $token, 'lease_expires_at' => now()->addSeconds(config()->integer('payments.operation_lease_seconds'))]);

        return $claimed === 1 ? $token : null;
    }

    public function release(int $operationId, string $token): void
    {
        DB::table('payment_operations')->where('id', $operationId)->where('lease_token', $token)->update(['lease_token' => null, 'lease_expires_at' => null]);
    }
}

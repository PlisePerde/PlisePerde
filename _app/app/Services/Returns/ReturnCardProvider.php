<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Contracts\PaymentProvider;
use App\Services\Payments\PaymentProviders;
use Illuminate\Support\Facades\DB;

/**
 * The card provider that took the money of a return's order, when an API driver can send it back.
 */
final readonly class ReturnCardProvider
{
    public function __construct(private PaymentProviders $providers) {}

    public function for(string $returnPublicId): ?PaymentProvider
    {
        $code = DB::table('payment_attempts as a')->join('returns as r', 'r.order_id', '=', 'a.order_id')->where('r.public_id', $returnPublicId)->where('a.status', 'succeeded')->orderByDesc('a.id')->value('a.provider');

        return is_string($code) ? $this->providers->refunder($code) : null;
    }
}

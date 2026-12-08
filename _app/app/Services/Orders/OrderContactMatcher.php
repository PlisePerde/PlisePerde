<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Models\Order;
use App\Services\Identity\EmailKey;
use App\Services\Identity\PhoneNormalizer;
use Illuminate\Support\Facades\DB;

/**
 * Whether the e-mail address or phone number a guest typed belongs to an order's contact (order lookup).
 */
final readonly class OrderContactMatcher
{
    public function __construct(private PhoneNormalizer $phones) {}

    public function matches(Order $order, string $contact): bool
    {
        $phone = $this->phones->toE164($contact);

        return DB::table('order_contacts')->where('order_id', $order->id)->where(static function ($query) use ($contact, $phone): void {
            $query->where('email', EmailKey::of($contact))->orWhere('phone', $contact);

            if ($phone !== null) {
                $query->orWhere('phone', $phone);
            }
        })->exists();
    }
}

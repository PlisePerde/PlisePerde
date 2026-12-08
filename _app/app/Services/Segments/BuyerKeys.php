<?php

declare(strict_types=1);

namespace App\Services\Segments;

use App\Services\Identity\EmailKey;
use App\Services\Identity\PhoneNormalizer;
use Illuminate\Support\Facades\DB;

/**
 * One-way keys of a buyer's e-mail address and phone number (KMP-19). A guest has no account to count orders on, so each order
 * leaves a keyed hash of the contact it was placed with; a later guest with the same address or number is recognised without the
 * contact being stored again, and the answer survives the anonymisation of the order's contact row. The key is an HMAC with the
 * application key, so the table alone cannot be turned back into addresses or numbers.
 */
final readonly class BuyerKeys
{
    public const string EMAIL = 'email';

    public const string PHONE = 'phone';

    private const string ALGORITHM = 'sha256';

    public function __construct(private PhoneNormalizer $phones) {}

    /**
     * @return array<string, string> kind => key, only for the contacts that were given
     */
    public function for(?string $email, ?string $phone): array
    {
        $keys = [];
        $email = EmailKey::of((string) $email);

        if ($email !== '') {
            $keys[self::EMAIL] = $this->hash(self::EMAIL, $email);
        }

        $phone = $this->normalizedPhone($phone);

        if ($phone !== null) {
            $keys[self::PHONE] = $this->hash(self::PHONE, $phone);
        }

        return $keys;
    }

    public function record(int $orderId, ?string $email, ?string $phone): void
    {
        foreach ($this->for($email, $phone) as $kind => $key) {
            DB::table('order_buyer_keys')->insertOrIgnore(['order_id' => $orderId, 'kind' => $kind, 'key_hash' => $key, 'created_at' => now()]);
        }
    }

    /**
     * Whether an order that counts as a purchase was placed before with any of these keys.
     *
     * @param  list<string>  $keys
     * @param  list<string>  $countedStatuses
     */
    public function havePurchased(array $keys, array $countedStatuses): bool
    {
        return $keys !== [] && DB::table('order_buyer_keys')->join('orders', 'orders.id', '=', 'order_buyer_keys.order_id')
            ->whereIn('order_buyer_keys.key_hash', $keys)->whereIn('orders.status', $countedStatuses)->exists();
    }

    private function normalizedPhone(?string $phone): ?string
    {
        $phone = trim((string) $phone);

        if ($phone === '') {
            return null;
        }

        // A number the library cannot read is still compared as it was written, so it is never silently skipped.
        return $this->phones->toE164($phone) ?? $phone;
    }

    private function hash(string $kind, string $value): string
    {
        return hash_hmac(self::ALGORITHM, $kind.':'.$value, config()->string('app.key'));
    }
}

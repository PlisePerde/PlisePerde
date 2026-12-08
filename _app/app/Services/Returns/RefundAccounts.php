<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\PaymentMethod;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\TurkishText;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * The bank account a manual refund goes to. The customer's IBAN is validated (ISO 13616, IAD-28) and stored encrypted with the
 * last four digits beside it (IAD-29); the account holder is compared with the names on the order, and a different one is a
 * warning for staff (IAD-30).
 */
final readonly class RefundAccounts
{
    public function __construct(private IbanValidator $ibans, private TurkishText $text, private AuditLogger $audit) {}

    /**
     * Only orders without a card payment are refunded by hand (IAD-27).
     */
    public function isNeeded(int $orderId): bool
    {
        $method = Order::query()->whereKey($orderId)->value('payment_method');

        return $method instanceof PaymentMethod ? ! $method->isCard() : ! (PaymentMethod::tryFrom((string) $method)?->isCard() ?? false);
    }

    public function store(int $returnId, string $iban, string $holder): void
    {
        if (! $this->ibans->isValid($iban) || trim($holder) === '') {
            throw ReturnRequestException::invalidRefundAccount();
        }

        $normalized = $this->ibans->normalize($iban);

        DB::table('returns')->where('id', $returnId)->update([
            'refund_account_name' => mb_substr(trim($holder), 0, 255), 'refund_account_iban' => Crypt::encryptString($normalized),
            'refund_account_iban_last4' => substr($normalized, -4), 'refund_account_submitted_at' => now(), 'updated_at' => now(),
        ]);

        // Bank details changed: the trail keeps the event and the masked last four digits only, never the IBAN or the holder.
        $this->audit->record('returns', 'refund_account_submitted', 'Refund account submitted', [
            'return' => (string) DB::table('returns')->where('id', $returnId)->value('public_id'), 'iban_last4' => substr($normalized, -4),
        ]);
    }

    /**
     * The full IBAN of a return's account; null when none was given or it was purged. Reading it is the caller's audited act.
     */
    public function iban(int $returnId): ?string
    {
        $stored = DB::table('returns')->where('id', $returnId)->value('refund_account_iban');

        return is_string($stored) && $stored !== '' ? Crypt::decryptString($stored) : null;
    }

    /**
     * The account holder is the order's recipient or billing name; anyone else is a third party staff must look at (IAD-30).
     */
    public function matchesOrder(int $orderId, string $holder): bool
    {
        $names = DB::table('order_contacts')->where('order_id', $orderId)->get(['first_name', 'last_name'])
            ->map(static fn (object $row): string => $row->first_name.' '.$row->last_name)
            ->concat(DB::table('order_addresses')->where('order_id', $orderId)->get(['first_name', 'last_name', 'company_name'])->flatMap(static fn (object $row): array => [$row->first_name.' '.$row->last_name, (string) $row->company_name]));
        $wanted = $this->key($holder);

        return $wanted !== '' && $names->contains(fn (string $name): bool => $this->key($name) === $wanted);
    }

    private function key(string $name): string
    {
        return preg_replace('/\s+/u', ' ', trim($this->text->fold($name))) ?? '';
    }
}

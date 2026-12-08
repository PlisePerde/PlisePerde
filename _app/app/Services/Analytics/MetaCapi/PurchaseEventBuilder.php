<?php

declare(strict_types=1);

namespace App\Services\Analytics\MetaCapi;

use App\Models\Order;
use App\Services\Analytics\EcommerceEvents;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Localization\TurkishText;
use Illuminate\Support\Facades\DB;

/**
 * The Purchase event as Meta expects it: the same event_id the Pixel uses (so Meta merges the two) and personal values only as
 * SHA-256 of their normalised form (KVG-11).
 */
final readonly class PurchaseEventBuilder
{
    public function __construct(private EcommerceEvents $events, private TurkishText $text, private PhoneNormalizer $phones) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Order $order, string $sourceUrl): array
    {
        $purchase = $this->events->purchase($order);
        $contact = DB::table('order_contacts')->where('order_id', $order->id)->first(['email', 'phone']);
        $email = $contact->email ?? null;
        $phone = $contact->phone ?? null;
        $country = DB::table('order_addresses')->where('order_id', $order->id)->orderBy('id')->value('country_code');

        // Meta wants the number in digits with its country code and no plus sign; a number that cannot be read that way is left out.
        $e164 = is_string($phone) ? $this->phones->toE164($phone, is_string($country) ? $country : null) : null;

        $userData = array_filter([
            'em' => $this->hash(is_string($email) ? $this->text->lower(trim($email), 'en') : null),
            'ph' => $this->hash($e164 === null ? null : ltrim($e164, '+')),
            'country' => $this->hash(is_string($country) ? $this->text->lower($country, 'en') : null),
        ]);

        return [
            'event_name' => 'Purchase',
            'event_time' => now()->getTimestamp(),
            'event_id' => $purchase['event_id'] ?? $order->public_id,
            'action_source' => 'website',
            'event_source_url' => $sourceUrl,
            'user_data' => $userData,
            'custom_data' => ['currency' => $purchase['currency'], 'value' => $purchase['value'], 'order_id' => $order->order_number],
        ];
    }

    private function hash(?string $value): ?string
    {
        return $value === null || $value === '' ? null : hash('sha256', $value);
    }
}

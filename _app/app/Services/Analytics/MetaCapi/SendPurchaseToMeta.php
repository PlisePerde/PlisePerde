<?php

declare(strict_types=1);

namespace App\Services\Analytics\MetaCapi;

use App\Models\Order;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends the Purchase of an order to Meta from the server, but only when the Pixel id and token are set, the order's owner has a
 * current marketing consent on record and this order was not sent before (KVG-08, KVG-11). A failed send never breaks the order page.
 */
final readonly class SendPurchaseToMeta
{
    public function __construct(private IntegrationSettings $settings, private ConversionsApiClient $client, private PurchaseEventBuilder $builder) {}

    public function handle(Order $order, ?string $consentId, string $sourceUrl): bool
    {
        $pixel = $this->settings->meta_pixel_id;
        $token = $this->settings->meta_capi_access_token;

        if ($pixel === null || $pixel === '' || $token === null || $token === '' || ! $this->hasMarketingConsent($consentId)) {
            return false;
        }

        if (! Cache::add('capi:purchase:'.$order->public_id, true, now()->addDays(config()->integer('analytics.meta_capi.dedupe_days')))) {
            return false;
        }

        try {
            $this->client->send($pixel, $token, $this->builder->build($order, $sourceUrl));
        } catch (Throwable $exception) {
            Cache::forget('capi:purchase:'.$order->public_id);
            Log::warning('Meta Conversions API send failed', ['order' => $order->public_id, 'error' => Str::limit($exception->getMessage(), 200)]);

            return false;
        }

        return true;
    }

    /**
     * The newest consent record of this anonymous id decides: a later withdrawal or rejection wins over an earlier acceptance.
     */
    private function hasMarketingConsent(?string $consentId): bool
    {
        if ($consentId === null || preg_match('/^[0-9A-Z]{26}$/', $consentId) !== 1) {
            return false;
        }

        return (bool) DB::table('cookie_consents')->where('consent_id', $consentId)->orderByDesc('id')->value('marketing');
    }
}

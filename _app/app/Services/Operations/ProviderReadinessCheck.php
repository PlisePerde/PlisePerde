<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Settings\IntegrationSettings;
use App\Settings\MessagingSettings;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\DB;

/**
 * Launch gate for the outward services that have no real account yet (Q-16, S5-096): shipping needs a carrier that is switched on in an
 * active zone with a rate table, the AI assistant (optional) must not point at the test driver or at a driver without its key, the
 * mail sender must be a real address, and no switched-on payment or SMS provider may be left in its test mode (DKR-02). Each gap is
 * named so `ops:launch-check` stops the deploy.
 */
final readonly class ProviderReadinessCheck
{
    /** The driver name of the test double, which exists outside production only. */
    private const string TEST_DRIVER = 'fake';

    /** The sender address of an untouched install. */
    private const string PLACEHOLDER_SENDER_DOMAIN = 'example.com';

    private const string LIVE_MODE = 'live';

    public function __construct(private IntegrationSettings $integrations, private PaymentSettings $payments, private MessagingSettings $messaging) {}

    /**
     * @return list<string>
     */
    public function problems(): array
    {
        return [...$this->shipping(), ...$this->ai(), ...$this->mail(), ...$this->testModes()];
    }

    /**
     * @return list<string>
     */
    private function shipping(): array
    {
        $ready = DB::table('shipping_carriers as c')->join('shipping_carrier_zones as z', 'z.carrier_id', '=', 'c.id')->join('zones', 'zones.id', '=', 'z.zone_id')
            ->where('c.is_active', true)->where('z.is_active', true)->where('zones.is_active', true)
            ->whereExists(static fn ($query) => $query->select(DB::raw(1))->from('shipping_rates as r')->whereColumn('r.carrier_id', 'c.id')->whereColumn('r.zone_id', 'z.zone_id'))
            ->exists();

        return $ready ? [] : ['No shipping carrier is switched on in an active zone with a rate table (shipping, Q-16).'];
    }

    /**
     * @return list<string>
     */
    private function ai(): array
    {
        $provider = trim((string) $this->integrations->ai_provider);

        if ($provider === '') {
            return [];
        }

        if ($provider === self::TEST_DRIVER) {
            return ['The AI assistant points at the test driver "'.self::TEST_DRIVER.'" (integrations.ai_provider, Q-16).'];
        }

        if (! array_key_exists($provider, config()->array('ai.providers'))) {
            return ['The AI driver "'.$provider.'" is not registered in config/ai.php (integrations.ai_provider, Q-16).'];
        }

        return trim((string) $this->integrations->ai_api_key) === '' ? ['The AI driver "'.$provider.'" has no API key (integrations.ai_api_key, Q-16).'] : [];
    }

    /**
     * @return list<string>
     */
    private function mail(): array
    {
        $address = config()->string('mail.from.address');

        return str_ends_with($address, '@'.self::PLACEHOLDER_SENDER_DOMAIN) ? ['MAIL_FROM_ADDRESS is the placeholder "'.$address.'": mail would go out from an address the shop does not own.'] : [];
    }

    /**
     * @return list<string>
     */
    private function testModes(): array
    {
        $providers = [
            'payments.iyzico_mode' => [$this->payments->iyzico_enabled, $this->payments->iyzico_mode],
            'payments.paytr_mode' => [$this->payments->paytr_enabled, $this->payments->paytr_mode],
            'messaging.netgsm_mode' => [$this->messaging->sms_enabled, $this->messaging->netgsm_mode],
        ];
        $problems = [];

        foreach ($providers as $setting => [$enabled, $mode]) {
            if ($enabled && $mode !== self::LIVE_MODE) {
                $problems[] = 'A switched-on provider is still in test mode ('.$setting.' = '.$mode.'): set it to live or switch it off before launch (DKR-02).';
            }
        }

        return $problems;
    }
}

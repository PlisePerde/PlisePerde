<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\AppDevices\StoreAppAgent;
use App\Services\Consent\ConsentLifetime;
use App\Services\Consent\ConsentRecorder;
use App\Settings\IntegrationSettings;
use App\Settings\LegalSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Cookie banner and preference centre (KVG-07, KVG-15). The page HTML carries no visitor state: the browser decides from its
 * own consent cookie whether to show the banner (KVG-16). Each button is one Livewire action that records the choice and
 * announces it to the page, where the consent script stores the cookie and starts or stops the tags.
 */
final class CookieConsent extends Component
{
    public bool $inline = false;

    public function acceptAll(?string $previousId = null): void
    {
        $this->store($previousId, true, true, 'accept_all');
    }

    public function rejectAll(?string $previousId = null): void
    {
        $this->store($previousId, false, false, 'reject_all');
    }

    public function savePreferences(bool $analytics, bool $marketing, ?string $previousId = null): void
    {
        $this->store($previousId, $analytics, $marketing, 'custom');
    }

    public function withdraw(?string $previousId = null): void
    {
        $this->store($previousId, false, false, 'withdraw');
    }

    public function render(): View
    {
        $integrations = app(IntegrationSettings::class);

        return view('livewire.store.cookie-consent', [
            'version' => app(LegalSettings::class)->cookie_consent_version,
            'ttlDays' => app(ConsentLifetime::class)->days(),
            'ga4' => $integrations->ga4_measurement_id,
            'gtm' => $integrations->gtm_container_id,
            'pixel' => $integrations->meta_pixel_id,
            // Ahrefs does not count localhost and says so in the console on every page, so a local site leaves it out.
            'ahrefs' => app()->isLocal() ? null : $integrations->ahrefs_analytics_key,
            'adsense' => $integrations->adsense_publisher_id,
            'adsenseOpen' => $integrations->adsense_without_consent,
            'appAgent' => config()->string('app_shell.agent_token'),
            'cookies' => config()->array('cookies.cookies'),
        ]);
    }

    private function store(?string $previousId, bool $analytics, bool $marketing, string $action): void
    {
        // Inside the store app only the necessary cookies run: the app reports no advertising or analytics (app store privacy declaration, spec 092 R16).
        $inApp = StoreAppAgent::sent(request());
        $analytics = $analytics && ! $inApp;
        $marketing = $marketing && ! $inApp;
        $choice = app(ConsentRecorder::class)->record($previousId, $analytics, $marketing, $action, app()->getLocale(), Auth::id() === null ? null : (int) Auth::id());

        $this->dispatch('consent-saved', id: $choice['id'], analytics: $choice['analytics'], marketing: $choice['marketing'], version: $choice['version']);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Settings\SecuritySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cloudflare Turnstile server-side check for public forms (SEC-14). Active only while it is switched on and both keys are
 * set; once active it fails closed: a missing token, a rejected token or an unreachable provider all count as "not human".
 */
final readonly class TurnstileVerifier
{
    /** Container flag set while a response contains the widget, so the policy header costs no settings read on other pages. */
    public const string WIDGET_RENDERED = 'turnstile.widget_rendered';

    public function __construct(private SecuritySettings $settings) {}

    public function enabled(): bool
    {
        return $this->settings->turnstile_enabled
            && $this->filled($this->settings->turnstile_site_key)
            && $this->filled($this->settings->turnstile_secret_key);
    }

    public function widgetRendered(Request $request): bool
    {
        return $request->attributes->get(self::WIDGET_RENDERED) === true;
    }

    /**
     * Called by the widget component: the policy header of this response must let the provider in.
     */
    public function markWidgetRendered(): void
    {
        request()->attributes->set(self::WIDGET_RENDERED, true);
    }

    public function siteKey(): string
    {
        return (string) $this->settings->turnstile_site_key;
    }

    public function passes(?string $token, ?string $ip): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        if ($token === null || $token === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(config()->integer('security.turnstile.timeout_seconds'))
                ->post(config()->string('security.turnstile.verify_url'), array_filter([
                    'secret' => $this->settings->turnstile_secret_key,
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (Throwable) {
            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }

    /**
     * Hosts the storefront policy must allow while the check is on, by directive.
     *
     * @return array<string, list<string>>
     */
    public function cspSources(): array
    {
        if (! $this->enabled()) {
            return [];
        }

        $host = config()->string('security.turnstile.host');

        return ['script-src' => [$host], 'frame-src' => [$host], 'connect-src' => [$host]];
    }

    private function filled(?string $value): bool
    {
        return $value !== null && $value !== '';
    }
}

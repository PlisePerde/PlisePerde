<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Services\Identity\AuthGuards;
use App\Settings\SecuritySettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registers the named limiters; every value comes from the security.rate_limits setting with a config fallback (GVN-06).
 */
final class RateLimits
{
    public function register(): void
    {
        foreach (array_keys(config()->array('rate-limits')) as $name) {
            RateLimiter::for(
                str_replace('_', '-', (string) $name),
                fn (Request $request): Limit => $this->limit((string) $name, $request),
            );
        }
    }

    /**
     * @return array{max: int, decay_seconds: int}
     */
    public function values(string $name): array
    {
        /** @var array<string, array{max: int, decay_seconds: int}> $fallback */
        $fallback = config()->array('rate-limits');

        /** @var array<string, array{max?: int, decay_seconds?: int}>|null $configured */
        $configured = rescue(static fn (): array => app(SecuritySettings::class)->rate_limits, null, false);

        return [
            'max' => (int) ($configured[$name]['max'] ?? $fallback[$name]['max']),
            'decay_seconds' => (int) ($configured[$name]['decay_seconds'] ?? $fallback[$name]['decay_seconds']),
        ];
    }

    private function limit(string $name, Request $request): Limit
    {
        $values = $this->values($name);
        $key = match ($name) {
            // One ceiling per form or per provider endpoint, so a noisy one cannot use up the budget of another.
            'forms', 'webhooks' => $request->ip().'|'.$request->path(),
            // Staff behind one office address must not share a budget.
            'livewire_update' => ($user = $request->user() ?? $request->user(AuthGuards::STAFF)) === null ? (string) $request->ip() : 'user:'.$user->getAuthIdentifier(),
            default => (string) $request->ip(),
        };

        $limit = Limit::perSecond($values['max'], $values['decay_seconds'])->by($key);

        // A flooded report endpoint drops the surplus without saying so: the browser has nothing to retry.
        return $name === 'csp_report' ? $limit->response(static fn (): Response => response()->noContent()) : $limit;
    }
}

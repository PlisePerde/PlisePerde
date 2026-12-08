<?php

declare(strict_types=1);

namespace App\Services\Consent;

use App\Settings\LegalSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes the visitor's cookie choice (KVG-13). The record is append-only; the anonymous consent id comes from the visitor's
 * own consent cookie when it is a well-formed id, otherwise a new one is made. `necessary` is not a choice and is not stored.
 */
final readonly class ConsentRecorder
{
    private const array ACTIONS = ['accept_all', 'reject_all', 'custom', 'withdraw'];

    public function __construct(private LegalSettings $legal) {}

    /**
     * @return array{id: string, analytics: bool, marketing: bool, version: int}
     */
    public function record(?string $previousId, bool $analytics, bool $marketing, string $action, string $locale, ?int $userId): array
    {
        abort_unless(in_array($action, self::ACTIONS, true), 422);

        $id = $this->reusableId($previousId, $userId) ?? Str::upper((string) Str::ulid());

        DB::table('cookie_consents')->insert([
            'consent_id' => $id, 'analytics' => $analytics, 'marketing' => $marketing, 'policy_version' => $this->legal->cookie_consent_version,
            'locale' => $locale, 'action' => $action, 'user_id' => $userId, 'created_at' => now(),
        ]);

        return ['id' => $id, 'analytics' => $analytics, 'marketing' => $marketing, 'version' => $this->legal->cookie_consent_version];
    }

    /**
     * Copies the latest anonymous choice of this chain to the member who just signed in; a chain that belongs to anyone is left
     * as it is.
     */
    public function linkToMember(string $consentId, int $userId): void
    {
        if ($this->reusableId($consentId, null) === null) {
            return;
        }

        $latest = DB::table('cookie_consents')->where('consent_id', $consentId)->orderByDesc('id')->first();

        if ($latest === null || $latest->user_id !== null) {
            return;
        }

        DB::table('cookie_consents')->insert([
            'consent_id' => $consentId, 'analytics' => $latest->analytics, 'marketing' => $latest->marketing, 'policy_version' => $latest->policy_version,
            'locale' => $latest->locale, 'action' => $latest->action, 'user_id' => $userId, 'created_at' => now(),
        ]);
    }

    /**
     * An id comes from the client, so it is reused only when this server issued it and it does not belong to someone else's account:
     * an invented id starts a new chain, and a chain that a signed-in member owns continues only for that member.
     */
    private function reusableId(?string $previousId, ?int $userId): ?string
    {
        if (! is_string($previousId) || preg_match('/^[0-9A-Z]{26}$/', $previousId) !== 1) {
            return null;
        }

        $owners = DB::table('cookie_consents')->where('consent_id', $previousId)->whereNotNull('user_id')->distinct()->pluck('user_id');

        if (! DB::table('cookie_consents')->where('consent_id', $previousId)->exists()) {
            return null;
        }

        return $owners->contains(static fn (mixed $owner): bool => (int) $owner !== $userId) ? null : $previousId;
    }
}

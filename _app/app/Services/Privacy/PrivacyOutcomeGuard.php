<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Enums\PrivacyAnswerChannel;
use App\Models\PrivacyRequest;
use App\Models\User;

/**
 * Whether the outcome staff name for a request really happened: "erased" needs an anonymized account when one exists, and
 * "export delivered" needs a prepared export when the person has an account. Without an account there is nothing the system
 * can prepare, so the delivery must be recorded as made outside it.
 */
final readonly class PrivacyOutcomeGuard
{
    public const string ERASED = 'erased';

    public const string EXPORT_DELIVERED = 'export_delivered';

    public const string NOTHING_HELD = 'nothing_held';

    public function __construct(private PrivacySubject $subject) {}

    /**
     * @return string|null why the outcome is refused (a `privacy_admin.refusals` key); null when it may be recorded
     */
    public function refusal(PrivacyRequest $request, string $outcome, PrivacyAnswerChannel $channel): ?string
    {
        if (! in_array($outcome, [self::ERASED, self::EXPORT_DELIVERED, self::NOTHING_HELD], true)) {
            return null;
        }

        $account = $this->subject->account($request);

        // An account that still holds the person's name and address is data held; "nothing held" would answer the person wrongly (TD-198).
        if ($outcome === self::NOTHING_HELD) {
            return $account instanceof User && $account->status !== User::STATUS_ANONYMIZED ? 'data_held' : null;
        }

        if ($outcome === self::ERASED) {
            return $account instanceof User && $account->status !== User::STATUS_ANONYMIZED ? 'not_erased' : null;
        }

        if ($request->export_prepared_at !== null) {
            return null;
        }

        if ($account instanceof User) {
            return 'export_missing';
        }

        return $channel === PrivacyAnswerChannel::Offline ? null : 'export_only_offline';
    }
}

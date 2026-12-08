<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Services\Audit\AuditLogger;
use App\Services\Identity\EmailKey;
use Illuminate\Support\Facades\Auth;

/**
 * Looking up a person by address is a read of personal data, so the search is audited (X-01, KVKK): who searched and when, with
 * a short fingerprint of the key so two searches for one person can be matched, never the address itself. The table asks the query
 * for rows and for their count, so one request writes one record per distinct term.
 */
final class SubscriberSearchAudit
{
    private const int FINGERPRINT_LENGTH = 12;

    private const string REQUEST_FLAG = 'subscriber_search_audited';

    public static function record(string $term): void
    {
        $key = EmailKey::of(trim($term));
        $fingerprint = substr(hash('sha256', $key), 0, self::FINGERPRINT_LENGTH);

        $written = (array) request()->attributes->get(self::REQUEST_FLAG, []);

        if (in_array($fingerprint, $written, true)) {
            return;
        }

        request()->attributes->set(self::REQUEST_FLAG, [...$written, $fingerprint]);
        app(AuditLogger::class)->record('privacy', 'subscriber_searched', 'Newsletter subscriber searched by address', ['term' => $fingerprint], null, Auth::user());
    }
}

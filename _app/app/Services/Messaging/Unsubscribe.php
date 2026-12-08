<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Services\Routing\SignedPath;
use App\Services\Routing\TokenPageUrl;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use JsonException;

/**
 * The one-click opt-out of commercial messages (IYS-13, no sign-in): a signed link. The channel and the address travel
 * inside one encrypted token, so the address never shows in access logs, Referer headers or browser history (KVKK data minimisation, ADR-0147).
 * Withdrawing writes a new consent row that points at the text version the person had agreed to.
 */
final readonly class Unsubscribe
{
    public function __construct(private ConsentLedger $ledger) {}

    public function url(string $channel, string $recipientKey, ?string $locale = null): string
    {
        return SignedPath::make(TokenPageUrl::path('unsubscribe', $locale ?? app()->getLocale()), ['subject' => $this->seal($channel, $recipientKey)]);
    }

    /**
     * The channel and address a request points at: the encrypted token of current links, or the plain query of links
     * mailed before ADR-0147 (still signed, so they keep working).
     *
     * @return array{channel: string, recipient: string}|null
     */
    public function target(Request $request): ?array
    {
        $subject = $request->query('subject');

        if (is_string($subject)) {
            return $this->open($subject);
        }

        $channel = $request->query('channel');
        $recipient = $request->query('recipient');

        return is_string($channel) && is_string($recipient) ? ['channel' => $channel, 'recipient' => $recipient] : null;
    }

    public function withdraw(string $channel, string $recipientKey): void
    {
        $last = DB::table('consents')->where('recipient_key', $recipientKey)->where('channel', $channel)->orderByDesc('occurred_at')->orderByDesc('id')->first();

        if ($last === null) {
            DB::table('suppression_list')->insertOrIgnore(['channel' => $channel, 'address_key' => $recipientKey, 'reason' => 'unsubscribed', 'created_at' => now()]);

            return;
        }

        if ($last->action === 'withdrawn') {
            return;
        }

        $this->ledger->withdraw($recipientKey, $channel, (int) $last->legal_document_version_id, 'unsubscribe_link', $last->user_id === null ? null : (int) $last->user_id);
    }

    private function seal(string $channel, string $recipientKey): string
    {
        return rtrim(strtr(base64_encode(Crypt::encryptString(json_encode(['c' => $channel, 'r' => $recipientKey], JSON_THROW_ON_ERROR))), '+/', '-_'), '=');
    }

    /**
     * @return array{channel: string, recipient: string}|null
     */
    private function open(string $subject): ?array
    {
        $raw = base64_decode(strtr($subject, '-_', '+/'), true);

        if ($raw === false) {
            return null;
        }

        try {
            $payload = json_decode(Crypt::decryptString($raw), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }

        return is_array($payload) && is_string($payload['c'] ?? null) && is_string($payload['r'] ?? null) ? ['channel' => $payload['c'], 'recipient' => $payload['r']] : null;
    }
}

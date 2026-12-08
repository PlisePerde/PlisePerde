<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Models\User;
use App\Services\Identity\EmailKey;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Security\RequestDigest;
use Illuminate\Support\Facades\DB;

/**
 * A person's current commercial-message choices per channel and the single way to change them from the profile or the
 * checkout (MUS-09, MUS-10). Only a real change writes a row; the text version is the one published right now.
 */
final readonly class ConsentPreferences
{
    public const array CHANNELS = ['email', 'sms', 'whatsapp'];

    public function __construct(private ConsentLedger $ledger, private ConsentTexts $texts, private PhoneNormalizer $phones) {}

    /**
     * The key a channel's permission is stored under for this address or number, or null when it cannot be used.
     */
    public function recipientKey(string $channel, ?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return $channel === 'email' ? EmailKey::of($value) : $this->phones->toE164($value);
    }

    public function isGranted(string $channel, ?string $recipientKey): bool
    {
        if ($recipientKey === null) {
            return false;
        }

        return DB::table('consents')->where('recipient_key', $recipientKey)->where('channel', $channel)->where('purpose', 'marketing')
            ->orderByDesc('occurred_at')->orderByDesc('id')->value('action') === 'granted';
    }

    /**
     * @return array{email: bool, sms: bool, whatsapp: bool}
     */
    public function stateFor(User $user): array
    {
        return [
            'email' => $this->isGranted('email', $this->recipientKey('email', $user->email)),
            'sms' => $this->isGranted('sms', $this->recipientKey('sms', $user->phone)),
            'whatsapp' => $this->isGranted('whatsapp', $this->recipientKey('whatsapp', $user->phone)),
        ];
    }

    /**
     * Double opt-in (the newsletter link), or the signed-in member choosing again for an address they have verified.
     */
    private function isConfirmed(?User $user, string $channel, string $key, string $source): bool
    {
        if ($source === 'newsletter_form') {
            return true;
        }

        if (! $user instanceof User || $source !== 'preference_center') {
            return false;
        }

        return $channel === 'email'
            ? $user->email_verified_at !== null && $this->recipientKey('email', $user->email) === $key
            : $user->phone_verified_at !== null && $this->recipientKey($channel, $user->phone) === $key;
    }

    /**
     * Writes a grant or a withdrawal only where the wanted state differs from the current one.
     *
     * @param  array{email?: bool, sms?: bool, whatsapp?: bool}  $wanted
     */
    public function apply(?User $user, string $locale, string $email, ?string $phone, array $wanted, string $source, ?string $ip): void
    {
        $versionId = $this->texts->current($locale);

        if ($versionId === null) {
            return;
        }

        $ipHash = app(RequestDigest::class)->ip($ip);
        $keys = ['email' => $this->recipientKey('email', $email), 'sms' => $this->recipientKey('sms', $phone), 'whatsapp' => $this->recipientKey('whatsapp', $phone)];

        foreach (self::CHANNELS as $channel) {
            $key = $keys[$channel];

            if (! array_key_exists($channel, $wanted) || $key === null || $this->isGranted($channel, $key) === $wanted[$channel]) {
                continue;
            }

            if ($wanted[$channel]) {
                $this->ledger->grant($key, $channel, $versionId, $source, $user?->id, $ipHash, $this->isConfirmed($user, $channel, $key, $source));
            } else {
                $this->ledger->withdraw($key, $channel, $versionId, $source, $user?->id, $ipHash);
            }
        }
    }
}

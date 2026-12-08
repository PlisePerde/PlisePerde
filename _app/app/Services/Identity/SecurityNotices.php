<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Contracts\CustomerLinks;
use App\Enums\SecurityChange;
use App\Mail\SecurityNoticeMail;
use App\Models\User;
use App\Services\Messaging\MessageKey;
use App\Services\Routing\SiteUrl;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Sends the security warning to the account's address and, when the address itself changed, to the former one too (MUS-69).
 */
final readonly class SecurityNotices
{
    public function __construct(private CustomerLinks $links) {}

    public function send(User $user, SecurityChange $change, ?string $formerEmail = null, ?string $accountUrl = null): void
    {
        $addresses = array_unique(array_filter([(string) $user->email, $formerEmail], static fn (?string $address): bool => $address !== null && $address !== ''));
        $mail = new SecurityNoticeMail($user->preferred_locale ?? app()->getLocale(), $change, $accountUrl ?? SiteUrl::fromAppUrl($this->links->security($user->preferred_locale)));

        foreach ($addresses as $address) {
            // Every change is its own message; the key travels with the queued job, so a retry of it never mails twice.
            Mail::to($address)->queue(MessageKey::tag(clone $mail, MessageKey::of('security_alert', 'user', (string) $user->public_id, $change->value.'-'.Str::ulid(), 'mail')));
        }
    }
}

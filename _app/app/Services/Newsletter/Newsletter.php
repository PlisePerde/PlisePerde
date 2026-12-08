<?php

declare(strict_types=1);

namespace App\Services\Newsletter;

use App\Mail\NewsletterConfirmMail;
use App\Mail\NewsletterWelcomeMail;
use App\Services\Messaging\ConsentGate;
use App\Services\Messaging\ConsentPreferences;
use App\Services\Messaging\ConsentTexts;
use App\Services\Messaging\Mail\MailDispatcher;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\Templates\TemplateStates;
use App\Services\Messaging\Unsubscribe;
use App\Services\Routing\SiteUrl;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Newsletter sign-up with double opt-in (IYS-08): the form only sends a confirmation link; the e-mail permission is written to the
 * consent ledger (source `newsletter_form`) when that link is confirmed. Someone who already agreed gets no second message.
 */
final readonly class Newsletter
{
    public function __construct(private ConfirmationToken $tokens, private ConsentPreferences $consents, private ConsentTexts $texts, private ConsentGate $gate, private TemplateStates $states, private Unsubscribe $unsubscribe, private MailDispatcher $mail) {}

    /**
     * Whether the shop can collect newsletter permission: a published, approved permission text must exist in the language.
     */
    public function isOpen(string $locale): bool
    {
        return $this->texts->current($locale) !== null;
    }

    public function request(string $email, string $locale): void
    {
        $key = $this->consents->recipientKey('email', $email);

        if ($key === null || ! $this->isOpen($locale) || $this->consents->isGranted('email', $key)) {
            return;
        }

        Mail::to($email)->send(new NewsletterConfirmMail($locale, $this->link($locale, $this->tokens->make($email, $locale))));
    }

    public function isValid(string $token): bool
    {
        return $this->tokens->read($token) !== null;
    }

    public function confirm(string $token, ?string $ip): bool
    {
        $payload = $this->tokens->read($token);

        if ($payload === null || ! $this->isOpen($payload['locale'])) {
            return false;
        }

        $this->consents->apply(null, $payload['locale'], $payload['email'], null, ['email' => true], 'newsletter_form', $ip);
        $this->welcome($payload['email'], $payload['locale']);

        return true;
    }

    /**
     * The optional welcome (CK-028): commercial, so it needs the permission just recorded and the template switched on; a failure
     * never undoes the confirmation.
     */
    private function welcome(string $email, string $locale): void
    {
        $key = $this->consents->recipientKey('email', $email);

        if ($key === null || ! $this->states->isEnabled('newsletter_welcome') || ! $this->gate->commercial('email', $key)->allowed) {
            return;
        }

        try {
            $this->mail->send($email, MessageKey::tag(new NewsletterWelcomeMail($locale, $this->unsubscribe->url('email', $key, $locale)), MessageKey::of('newsletter_welcome', 'newsletter', sha1($key), '1', 'mail')));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function link(string $locale, string $token): string
    {
        return SiteUrl::to(NewsletterConfirmUrl::path($locale, $token));
    }
}

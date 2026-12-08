<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Cart;
use App\Models\User;
use App\Services\Automations\AbandonedCheckouts;
use App\Services\Legal\LegalAcceptances;
use App\Services\Legal\LegalPages;
use App\Services\Localization\Locales;
use App\Services\Messaging\ConsentPreferences;
use App\Services\Messaging\ConsentTexts;
use App\Services\Routing\StorePages;
use Illuminate\Support\Facades\Auth;

/**
 * Legal texts and marketing permissions of the payment page, and the progress note an abandoned checkout is followed up with.
 * The component declares the contact and consent properties and `cart`.
 */
trait ManagesCheckoutConsent
{
    /**
     * Remembers how far the visitor got once contact details exist, so an abandoned checkout can be followed up (OTM-30, OTM-31).
     */
    public function updated(string $property): void
    {
        if ($property === 'email' || $property === 'phone') {
            $this->syncConsentBoxes();
        }

        $step = match ($property) {
            'email', 'phone', 'consentEmail', 'consentSms', 'consentWhatsapp' => 'contact',
            'addressLine', 'provinceId', 'districtId' => 'address',
            'shippingQuote' => 'shipping',
            'paymentMethod' => 'payment',
            default => null,
        };
        $cart = $this->cart;

        if ($step === null || ! $cart instanceof Cart) {
            return;
        }

        $email = filter_var($this->email, FILTER_VALIDATE_EMAIL) === false ? null : $this->email;
        $user = Auth::user();

        // Only a valid number is kept: the series reaches it by SMS or WhatsApp, and its permission is stored under the same E.164 key.
        $phone = app(ConsentPreferences::class)->recipientKey('sms', $this->phone === '' ? null : $this->phone);
        app(AbandonedCheckouts::class)->track($cart, $email, $phone, $step, $user instanceof User ? $user->id : null);

        if (str_starts_with($property, 'consent') && $this->offersConsent()) {
            // An SMS or WhatsApp permission hangs on the number alone; without a valid address only the e-mail channel is skipped.
            $this->recordConsent($user instanceof User ? $user : null, $email ?? '', $property);
        }
    }

    /**
     * Shows each box as the ledger stands for the typed address and number, so a permission given before is already ticked and a
     * box the visitor did not touch is never written as a withdrawal when another box changes (IYS-06).
     */
    protected function syncConsentBoxes(): void
    {
        $preferences = app(ConsentPreferences::class);
        $user = Auth::user();

        // Only a signed-in member's own address and number are read back: a visitor must not learn whether someone else's address agreed.
        $own = static fn (string $channel, ?string $typed, ?string $stored): ?string => $user instanceof User && $preferences->recipientKey($channel, $typed) === $preferences->recipientKey($channel, $stored) ? $preferences->recipientKey($channel, $typed) : null;

        $this->consentEmail = $preferences->isGranted('email', $own('email', $this->email, $user?->email));
        $this->consentSms = $preferences->isGranted('sms', $own('sms', $this->phone, $user?->phone));
        $this->consentWhatsapp = $preferences->isGranted('whatsapp', $own('whatsapp', $this->phone, $user?->phone));
    }

    /**
     * A ticked box is the person's own act (IYS-06), so it is recorded when it happens, not only when an order is placed: a visitor who
     * leaves at the payment step has still said which channels may follow up. Unticking withdraws the same way.
     */
    protected function recordConsent(?User $user, string $email, ?string $property = null): void
    {
        // Only the box that was touched is written: a box the visitor left alone says nothing about its channel. Placing the order
        // writes the ticked boxes only, so an order never withdraws a permission the visitor was not asked about.
        $wanted = match ($property) {
            'consentEmail' => ['email' => $this->consentEmail],
            'consentSms' => ['sms' => $this->consentSms],
            'consentWhatsapp' => $this->offersWhatsAppConsent() ? ['whatsapp' => $this->consentWhatsapp] : [],
            default => array_filter(['email' => $this->consentEmail, 'sms' => $this->consentSms, 'whatsapp' => $this->offersWhatsAppConsent() && $this->consentWhatsapp]),
        };

        if ($wanted === []) {
            return;
        }

        app(ConsentPreferences::class)->apply($user, app()->getLocale(), $email, $this->phone === '' ? null : $this->phone, $wanted, 'checkout', request()->ip());
    }

    /**
     * The privacy notice is only linked, never ticked (YSL-15, KVG-04).
     *
     * @return array{label: string, url: string}|null
     */
    public function privacyNoticeLink(): ?array
    {
        return app(LegalPages::class)->link('kvkk_notice', app()->getLocale());
    }

    /**
     * Whether the contract texts of this language are approved; without them the page says so instead of taking an order (YSL-09).
     */
    public function isOpenInLocale(): bool
    {
        return app(LegalAcceptances::class)->isOpenIn(app()->getLocale());
    }

    /**
     * The notice shown instead of an order button while the contract texts of this language are not approved; it names the main language.
     */
    public function closedNotice(): string
    {
        $locales = app(Locales::class);

        // In the main language there is no other language to move to, so the notice must not send the visitor to "Turkish" on a Turkish page (T3A-001).
        if (app()->getLocale() === $locales->default()->code) {
            return (string) __('legal_gate.checkout_closed_main');
        }

        return (string) __('legal_gate.checkout_closed', ['language' => $locales->defaultLanguageName(app()->getLocale())]);
    }

    /**
     * The payment page of the main language, so the closed-language notice can be followed with one click (LEG-01-6070).
     */
    public function closedNoticeUrl(): string
    {
        return app(StorePages::class)->url('checkout', [], app(Locales::class)->default()->code, false);
    }

    /**
     * Whether the marketing-consent boxes are offered: only with a published consent text (IYS-07).
     */
    public function offersConsent(): bool
    {
        return app(ConsentTexts::class)->current(app()->getLocale()) !== null;
    }

    /**
     * A box exists only for a channel the visitor has given an address for: a permission needs a recipient key (consent blueprint section 1).
     */
    public function offersEmailConsent(): bool
    {
        return $this->offersConsent() && filter_var($this->email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function offersSmsConsent(): bool
    {
        return $this->offersConsent() && app(ConsentPreferences::class)->recipientKey('sms', $this->phone) !== null;
    }

    /**
     * The WhatsApp box only appears once a lawyer has confirmed commercial WhatsApp messages (IYS-05, Q-113).
     */
    public function offersWhatsAppConsent(): bool
    {
        return $this->offersSmsConsent() && config()->boolean('whatsapp.commercial_confirmed');
    }

    /**
     * @return array<int, array{code: string, version_id: int}>
     */
    public function legalDocuments(): array
    {
        return app(LegalAcceptances::class)->required(app()->getLocale());
    }
}

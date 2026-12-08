<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Localization\MissingTranslations;
use App\Services\Localization\TemplateLanguage;
use App\Services\Messaging\NotificationTemplates;
use App\Services\Messaging\OrderReferenceHeader;
use App\Services\Messaging\Templates\StaffTextBlock;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Mailable;

/**
 * Base of every message of the shop: it is written in its own language only, never completed from the fallback one (DIL-13).
 *
 * A queued message carries its recipient in the payload, so the payload is always encrypted (data-retention.md).
 */
abstract class ShopMail extends Mailable implements ShouldBeEncrypted
{
    /**
     * The language the message is written in (order, appointment or reader language; the main language for staff notices).
     */
    abstract protected function messageLocale(): string;

    /**
     * Marks the message as one of an order, so the send log can be searched by order number.
     */
    protected function aboutOrder(Order $order): void
    {
        $publicId = $order->getAttribute('public_id');

        if (is_string($publicId) && $publicId !== '') {
            $this->withSymfonyMessage(new OrderReferenceHeader($publicId));
        }
    }

    /**
     * The values of the message are also what the text staff added to the template can name (CK-028); the layout prints that text.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function buildViewData(): array
    {
        $data = parent::buildViewData();
        app(StaffTextBlock::class)->prime(app(NotificationTemplates::class)->keyFor(static::class), (string) ($this->locale ?: $this->messageLocale()), $data);

        return $data;
    }

    #[\Override]
    public function send($mailer)
    {
        return $this->inOwnLanguage(fn () => parent::send($mailer));
    }

    #[\Override]
    public function render()
    {
        return $this->inOwnLanguage(fn () => parent::render());
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $render
     * @return TResult
     */
    private function inOwnLanguage(callable $render): mixed
    {
        // Setting the mailable locale also makes Laravel render subject and view in it.
        $locale = $this->locale ?: $this->messageLocale();
        $this->locale($locale);

        try {
            // The collection stays open while the message is sent, so the last gate (OutgoingMailPolicy) can see what was missing.
            return app(MissingTranslations::class)->collect(fn (): mixed => app(TemplateLanguage::class)->withoutFallback($locale, $render))[0];
        } finally {
            app(StaffTextBlock::class)->clear();
        }
    }
}

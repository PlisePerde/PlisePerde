<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Orders\OrderLinks;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Shared body of the two bank-transfer mails (instructions, reminder): the account snapshot taken for the order, the amount and the
 * signed order link. Each subclass names only its subject and templates, so a later change of the shop's accounts never alters what
 * the customer was told (transactional, IYS-03).
 */
abstract class BankTransferMail extends ShopMail
{
    /**
     * @param  array{bank_name: string, account_holder: string, iban: string}  $account
     */
    public function __construct(protected readonly Order $order, protected readonly array $account)
    {
        $this->aboutOrder($order);
    }

    abstract protected function subjectLine(string $locale): string;

    /**
     * @return array{html: view-string, text: view-string}
     */
    abstract protected function templates(): array;

    /**
     * The WhatsApp way of sending the receipt (OTM-52): a chat with the shop that already names the order; null while the
     * shop has no WhatsApp number.
     */
    private function whatsappReceiptLink(string $locale): ?string
    {
        $chat = app(WhatsAppChatLink::class);
        $number = app(ContactSettings::class)->whatsapp_e164;

        return $chat->canOpen($number) ? $chat->to($number, (string) __('bank_transfer_whatsapp.message', ['number' => $this->order->order_number], $locale)) : null;
    }

    final public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine($this->order->locale));
    }

    final public function content(): Content
    {
        $locale = $this->order->locale;
        $total = Money::ofMinor($this->order->total_minor, $this->order->currency_code, $this->order->currency_exponent);
        $templates = $this->templates();

        return new Content(
            view: $templates['html'],
            text: $templates['text'],
            with: [
                'brand' => app(GeneralSettings::class)->brand_name,
                'locale' => $locale,
                'number' => $this->order->order_number,
                'account' => $this->account,
                'amount' => app(MoneyFormatter::class)->format($total, $locale),
                'due' => $this->order->payment_due_at === null ? null : app(ShopClock::class)->deadline($this->order->payment_due_at, $locale),
                'link' => app(OrderLinks::class)->signed($this->order),
                'whatsappReceiptLink' => $this->whatsappReceiptLink($locale),
            ],
        );
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}

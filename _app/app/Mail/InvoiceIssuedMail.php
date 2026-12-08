<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Invoice;
use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the customer that the legal document of their order was issued at the integrator (TCB-18; transactional, no
 * commercial content). The integrator's own PDF is attached when it offers one; the link leads members to /faturalar/ and
 * guests to their signed order page.
 */
final class InvoiceIssuedMail extends ShopMail
{
    public function __construct(
        private readonly Invoice $invoice,
        private readonly Order $order,
        private readonly string $link,
        private readonly bool $forMember,
        private readonly ?string $pdf = null,
    ) {
        $this->aboutOrder($order);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('invoice_mail.subject.'.$this->invoice->kind, ['order' => $this->order->order_number], $this->order->locale));
    }

    public function content(): Content
    {
        $locale = $this->order->locale;

        return new Content(view: 'mail.invoice-issued', text: 'mail.invoice-issued-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $locale,
            'kind' => $this->invoice->kind,
            'documentNumber' => (string) $this->invoice->document_number,
            'orderNumber' => $this->order->order_number,
            'amount' => app(MoneyFormatter::class)->format(Money::ofMinor($this->invoice->total_minor, $this->invoice->currency_code, $this->exponent()), $locale),
            'link' => $this->link,
            'forMember' => $this->forMember,
            'attached' => $this->hasPdf(),
        ]);
    }

    /**
     * The invoice's own currency decides the decimals; the order's value is used while both are the same currency.
     */
    private function exponent(): int
    {
        return $this->invoice->currency_code === $this->order->currency_code ? $this->order->currency_exponent : app(BaseCurrency::class)->exponentOf($this->invoice->currency_code);
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if (! $this->hasPdf()) {
            return [];
        }

        $pdf = (string) $this->pdf;
        $name = __('invoice_mail.file', ['number' => (string) $this->invoice->document_number], $this->order->locale).'.pdf';

        return [Attachment::fromData(static fn (): string => $pdf, $name)->withMime('application/pdf')];
    }

    private function hasPdf(): bool
    {
        return $this->pdf !== null && $this->pdf !== '';
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->order->locale;
    }
}

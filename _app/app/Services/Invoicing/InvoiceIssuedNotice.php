<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use App\Filament\Customer\Pages\Invoices;
use App\Mail\InvoiceIssuedMail;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\MessageLogWriter;
use App\Services\Orders\OrderLinks;
use App\Services\Routing\CustomerPanelPaths;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * E-mails the customer once a legal document is issued (TCB-18). The document row is claimed through `emailed_at` by a
 * conditional update, so a repeated event never sends twice; an order without an address sends nothing and the document
 * stays as it is. A failed send releases the claim and is thrown, so the outbox tries again later.
 */
final readonly class InvoiceIssuedNotice
{
    public function __construct(private InvoiceFiles $files, private OrderLinks $links, private MessageLogWriter $log) {}

    /**
     * @return bool whether an e-mail left for this document
     */
    public function send(string $invoicePublicId): bool
    {
        $invoice = Invoice::query()->where('public_id', $invoicePublicId)->first();

        if (! $invoice instanceof Invoice || $invoice->status !== 'issued' || $invoice->emailed_at !== null) {
            return false;
        }

        $order = Order::query()->findOrFail($invoice->order_id);
        $email = DB::table('order_contacts')->where('order_id', $order->id)->value('email');

        if (! is_string($email) || $email === '' || ! $this->claim($invoice)) {
            return false;
        }

        try {
            $mail = $this->mail($invoice, $order);
        } catch (InvoiceException|IntegratorBusyException $exception) {
            $this->release($invoice);

            throw $exception;
        }

        $sent = $this->deliver($mail, $invoice, $email, 'issued');

        if (! $sent) {
            // Stopped before leaving (e.g. the broken-template gate, which logs it and tells the staff): not sent.
            $this->release($invoice);
        }

        return $sent;
    }

    /**
     * Sends an issued document again at the request of staff. The message gets its own key, so the record of the first send
     * does not stop it.
     *
     * @return bool whether an e-mail left
     */
    public function resend(Invoice $invoice): bool
    {
        $order = Order::query()->findOrFail($invoice->order_id);
        $email = DB::table('order_contacts')->where('order_id', $order->id)->value('email');

        if ($invoice->status !== 'issued' || ! is_string($email) || $email === '') {
            return false;
        }

        $sent = $this->deliver($this->mail($invoice, $order), $invoice, $email, 'again-'.Str::ulid());

        if ($sent) {
            DB::table('invoices')->where('id', $invoice->id)->update(['emailed_at' => now()]);
        }

        return $sent;
    }

    private function deliver(InvoiceIssuedMail $mail, Invoice $invoice, string $email, string $step): bool
    {
        $key = MessageKey::of('invoice_issued', 'invoice', $invoice->public_id, $step, 'mail');

        try {
            $sent = Mail::to($email)->send(MessageKey::tag($mail, $key));
        } catch (Throwable $exception) {
            $this->release($invoice);
            report($exception);

            throw $exception;
        }

        return $sent !== null || $this->log->alreadySent($key);
    }

    private function mail(Invoice $invoice, Order $order): InvoiceIssuedMail
    {
        $forMember = $order->user_id !== null;
        $paths = app(CustomerPanelPaths::class);
        $link = $forMember ? Invoices::getUrl(panel: $paths->panelId($paths->memberLocale($order->locale))) : $this->links->signed($order);

        return new InvoiceIssuedMail($invoice, $order, $link, $forMember, $this->pdf($invoice));
    }

    /**
     * The stored PDF, fetched from the integrator and kept on the first call. While the integrator is still preparing it
     * the e-mail waits (the outbox tries again) for `invoicing.files.pdf_wait_minutes` after the document was issued; after
     * that, and on any other failure, the e-mail goes with the link alone.
     */
    private function pdf(Invoice $invoice): ?string
    {
        try {
            return $this->files->ensure($invoice);
        } catch (InvoiceException|IntegratorBusyException $exception) {
            if ($invoice->issued_at !== null && $invoice->issued_at->gt(now()->subMinutes(config()->integer('invoicing.files.pdf_wait_minutes')))) {
                throw $exception;
            }

            return null;
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    private function claim(Invoice $invoice): bool
    {
        return DB::table('invoices')->where('id', $invoice->id)->whereNull('emailed_at')->update(['emailed_at' => now()]) === 1;
    }

    private function release(Invoice $invoice): void
    {
        DB::table('invoices')->where('id', $invoice->id)->update(['emailed_at' => null]);
    }
}

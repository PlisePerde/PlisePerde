<?php

declare(strict_types=1);

namespace App\Services\Store\Preview\Sources;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Enums\ShipmentStatus;
use App\Mail\BankTransferExpiredMail;
use App\Mail\BankTransferInstructionsMail;
use App\Mail\BankTransferReminderMail;
use App\Mail\DeliveryReceiptMail;
use App\Mail\InvoiceIssuedMail;
use App\Mail\MeasurementUpdatedMail;
use App\Mail\OrderStatusMail;
use App\Mail\OrderUpdateMail;
use App\Mail\PaymentConfirmedMail;
use App\Mail\RefundMail;
use App\Mail\ReturnShipmentReminderMail;
use App\Mail\ReturnStatusMail;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\Returns\ReturnDestination;
use App\Services\Store\Preview\PreviewSource;
use App\Services\Store\Preview\SampleRecords;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Str;

/**
 * Previews of the order-related mails: status, shipping updates, payment, bank transfer, refund, return, invoice, measurement.
 */
final class OrderMailPreviews implements PreviewSource
{
    private const string SAMPLE_TRACKING = 'SAMPLE000001';

    private const string SAMPLE_RETURN_CODE = '123456789012';

    private const int SAMPLE_REFUND_MINOR = 123400;

    private const int SAMPLE_DIFFERENCE_MINOR = 4500;

    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    public function mails(): array
    {
        $mails = [
            'payment-confirmed' => static fn (SampleRecords $samples): Mailable => new PaymentConfirmedMail($samples->order()),
            'bank-transfer' => fn (SampleRecords $samples): Mailable => new BankTransferInstructionsMail($this->dueOrder($samples), $this->account()),
            'bank-transfer-reminder' => fn (SampleRecords $samples): Mailable => new BankTransferReminderMail($this->dueOrder($samples), $this->account()),
            'order-status--payment_expired' => static fn (SampleRecords $samples): Mailable => new BankTransferExpiredMail($samples->order()),
            'refund' => static fn (SampleRecords $samples): Mailable => new RefundMail($samples->order(), self::SAMPLE_REFUND_MINOR),
            'refund--manual_bank_transfer' => static fn (SampleRecords $samples): Mailable => new RefundMail($samples->order(), self::SAMPLE_REFUND_MINOR, RefundMail::MANUAL_METHOD),
            'return-status--shipment_reminder' => static fn (SampleRecords $samples): Mailable => new ReturnShipmentReminderMail($samples->order(), self::SAMPLE_RETURN_CODE),
            'delivery-receipt' => fn (SampleRecords $samples): Mailable => new DeliveryReceiptMail($this->appointment($samples), ''),
            'invoice-issued' => fn (SampleRecords $samples): Mailable => $this->invoiceMail($samples, 'sale', true),
            'invoice-issued--guest' => fn (SampleRecords $samples): Mailable => $this->invoiceMail($samples, 'sale', false),
            'invoice-issued--return' => fn (SampleRecords $samples): Mailable => $this->invoiceMail($samples, 'return', true),
            'invoice-issued--cancellation' => fn (SampleRecords $samples): Mailable => $this->invoiceMail($samples, 'cancellation', true),
        ];

        foreach ([MeasurementUpdatedMail::STATE_SAME => 0, MeasurementUpdatedMail::STATE_UP => self::SAMPLE_DIFFERENCE_MINOR, MeasurementUpdatedMail::STATE_DOWN => -self::SAMPLE_DIFFERENCE_MINOR] as $state => $difference) {
            $key = $state === MeasurementUpdatedMail::STATE_UP ? 'measurement-updated' : 'measurement-updated--'.$state;
            $mails[$key] = static fn (SampleRecords $samples): Mailable => new MeasurementUpdatedMail(
                $samples->order(),
                [['name' => 'Example blind', 'from' => '1200 × 1500 mm', 'to' => '1235 × 1510 mm']],
                $difference,
                $state,
            );
        }

        return $mails + $this->orderStatusMails() + $this->orderUpdateMails() + $this->returnStatusMails();
    }

    /**
     * @return array<string, \Closure(SampleRecords): never>
     */
    public function pdfs(): array
    {
        return [];
    }

    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    private function orderStatusMails(): array
    {
        $mails = [];

        foreach ([OrderStatus::Placed, OrderStatus::InProduction, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled] as $status) {
            $key = $status === OrderStatus::Placed ? 'order-status' : 'order-status--'.$status->value;
            $mails[$key] = static fn (SampleRecords $samples): Mailable => new OrderStatusMail($samples->order(), $status);
        }

        return $mails;
    }

    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    private function orderUpdateMails(): array
    {
        $mails = [];

        foreach ([ShipmentStatus::HandedOver, ShipmentStatus::OutForDelivery, ShipmentStatus::Delivered, ShipmentStatus::DeliveryFailed] as $status) {
            $key = $status === ShipmentStatus::OutForDelivery ? 'order-update' : 'order-update--'.$status->value;
            $mails[$key] = static fn (SampleRecords $samples): Mailable => new OrderUpdateMail($samples->order(), $status->value, ['tracking' => self::SAMPLE_TRACKING]);
        }

        return $mails;
    }

    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    private function returnStatusMails(): array
    {
        $mails = [];

        foreach ([ReturnStatus::Requested, ReturnStatus::InfoRequested, ReturnStatus::Approved, ReturnStatus::AwaitingShipment, ReturnStatus::Received, ReturnStatus::Rejected, ReturnStatus::Exchanged, ReturnStatus::CancelledByCustomer] as $status) {
            $key = $status === ReturnStatus::AwaitingShipment ? 'return-status' : 'return-status--'.$status->value;
            $mails[$key] = static fn (SampleRecords $samples): Mailable => self::returnMail($samples, $status);
        }

        return $mails;
    }

    private static function returnMail(SampleRecords $samples, ReturnStatus $status): ReturnStatusMail
    {
        $order = $samples->order();
        $line = $order->items->first();

        return new ReturnStatusMail(
            $order,
            $status,
            'Example note from the shop team.',
            self::SAMPLE_RETURN_CODE,
            'changed_mind',
            now()->toDateTimeString(),
            [($line === null ? '1' : (string) $line->quantity).' × '.($line->product_title_snapshot ?? 'Example blind')],
            app(ReturnDestination::class),
        );
    }

    private function dueOrder(SampleRecords $samples): Order
    {
        $order = $samples->order();
        $order->forceFill(['payment_due_at' => now()->addDays(2)]);

        return $order;
    }

    /**
     * @return array{bank_name: string, account_holder: string, iban: string}
     */
    private function account(): array
    {
        return ['bank_name' => 'Example Bank', 'account_holder' => 'Example Ltd.', 'iban' => 'TR00 0000 0000 0000 0000 0000 00'];
    }

    private function appointment(SampleRecords $samples): Appointment
    {
        $appointment = new Appointment;
        $appointment->forceFill([
            'public_id' => Str::upper((string) Str::ulid()), 'kind' => 'installation', 'contact_name' => $samples->user()->name,
            'locale' => app()->getLocale(), 'scheduled_start_at' => now()->addDay()->setTime(10, 0), 'scheduled_end_at' => now()->addDay()->setTime(11, 0),
        ]);

        return $appointment;
    }

    private function invoiceMail(SampleRecords $samples, string $kind, bool $forMember): InvoiceIssuedMail
    {
        $order = $samples->order();
        $invoice = new Invoice;
        $invoice->forceFill([
            'public_id' => Str::upper((string) Str::ulid()), 'kind' => $kind, 'document_number' => 'ABC2026000000001', 'status' => 'issued',
            'currency_code' => $order->currency_code, 'total_minor' => $order->total_minor, 'tax_minor' => 0,
        ]);

        return new InvoiceIssuedMail($invoice, $order, url('/'), $forMember);
    }
}

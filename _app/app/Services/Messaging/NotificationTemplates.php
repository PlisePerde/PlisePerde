<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\AdminLinks;
use App\Data\Automations\RecoveryCode;
use App\Enums\CustomerNotice;
use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Enums\SecurityChange;
use App\Mail\AbandonedCartMail;
use App\Mail\AccountErasedMail;
use App\Mail\AccountExistsMail;
use App\Mail\AppointmentMail;
use App\Mail\BackInStockConfirmMail;
use App\Mail\BackInStockMail;
use App\Mail\BackupAlertMail;
use App\Mail\BankTransferExpiredMail;
use App\Mail\BankTransferInstructionsMail;
use App\Mail\BankTransferRejectedMail;
use App\Mail\BankTransferReminderMail;
use App\Mail\CashOnDeliveryReceivedMail;
use App\Mail\ContactReceivedMail;
use App\Mail\DealerApplicationMail;
use App\Mail\DeliveryDateChangedMail;
use App\Mail\DeliveryReceiptMail;
use App\Mail\InstallationCompletedMail;
use App\Mail\InvoiceIssuedMail;
use App\Mail\LegalNoticeMail;
use App\Mail\LowRatingMail;
use App\Mail\MeasurementUpdatedMail;
use App\Mail\NewsletterConfirmMail;
use App\Mail\NewsletterWelcomeMail;
use App\Mail\OrderPackedMail;
use App\Mail\OrderStatusMail;
use App\Mail\OrderUpdateMail;
use App\Mail\OtpCodeMail;
use App\Mail\PartialShipmentMail;
use App\Mail\PasswordResetMail;
use App\Mail\PaymentConfirmedMail;
use App\Mail\PaymentFailedMail;
use App\Mail\PaymentLinkMail;
use App\Mail\PersonalDataReadyMail;
use App\Mail\PrivacyRequestVerifyMail;
use App\Mail\PurchaseOrderMail;
use App\Mail\QuestionAnsweredMail;
use App\Mail\QuestionReceivedMail;
use App\Mail\RefundMail;
use App\Mail\ReturnShipmentReminderMail;
use App\Mail\ReturnStatusMail;
use App\Mail\ReviewInviteMail;
use App\Mail\ReviewReplyMail;
use App\Mail\SecurityNoticeMail;
use App\Mail\ServiceRequestStatusMail;
use App\Mail\StaffAlertMail;
use App\Mail\StoreReviewReplyMail;
use App\Mail\WelcomeMail;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\Newsletter\NewsletterConfirmUrl;
use App\Services\Orders\OrderNumberFormat;
use App\Services\Privacy\ExportLifetime;
use App\Services\Regions\BaseCurrency;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\SiteUrl;
use App\Services\Routing\StorePages;
use App\Services\Routing\TokenPageUrl;
use App\Settings\AutomationSettings;
use App\Settings\OrderSettings;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Str;

/**
 * The e-mail templates of the shop (BLD-28, BLD-30). The message kind of every template is fixed here, in code: consent checks
 * depend on it, so it is never an admin setting. Samples are invented values; no real customer data reaches a preview.
 */
final class NotificationTemplates
{
    /** A token and a product address no real record has: sample links open the right page of this shop and find nothing. */
    private const string SAMPLE_TOKEN = 'SAMPLE';

    private const int SAMPLE_DELAY_DAYS = 3;

    private const string SAMPLE_SLUG = 'sample-product';

    private const string SAMPLE_PUBLIC_ID = '00000000000000000000000000';

    /** A real order that stands in for the invented one while a preview is drawn; never saved, never sent (CK-028). */
    private ?Order $previewOrder = null;

    /**
     * @var array<string, array{class: class-string<Mailable>, kind: string, internal: bool, logged_elsewhere: bool}>
     */
    private const array TEMPLATES = [
        'order_status' => ['class' => OrderStatusMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'order_update' => ['class' => OrderUpdateMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'purchase_order' => ['class' => PurchaseOrderMail::class, 'kind' => 'transactional', 'internal' => true, 'logged_elsewhere' => false],
        'review_invite' => ['class' => ReviewInviteMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'review_reply' => ['class' => ReviewReplyMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'store_review_reply' => ['class' => StoreReviewReplyMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'question_answered' => ['class' => QuestionAnsweredMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'back_in_stock_confirm' => ['class' => BackInStockConfirmMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'back_in_stock' => ['class' => BackInStockMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'abandoned_cart' => ['class' => AbandonedCartMail::class, 'kind' => 'commercial', 'internal' => false, 'logged_elsewhere' => true],
        'dealer_application' => ['class' => DealerApplicationMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'personal_data_ready' => ['class' => PersonalDataReadyMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'newsletter_confirm' => ['class' => NewsletterConfirmMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'privacy_request_verify' => ['class' => PrivacyRequestVerifyMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'backup_alert' => ['class' => BackupAlertMail::class, 'kind' => 'transactional', 'internal' => true, 'logged_elsewhere' => false],
        'low_rating' => ['class' => LowRatingMail::class, 'kind' => 'transactional', 'internal' => true, 'logged_elsewhere' => false],
        'staff_alert' => ['class' => StaffAlertMail::class, 'kind' => 'transactional', 'internal' => true, 'logged_elsewhere' => false],
        'appointment' => ['class' => AppointmentMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'delivery_receipt' => ['class' => DeliveryReceiptMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'account_erased' => ['class' => AccountErasedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'security_alert' => ['class' => SecurityNoticeMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'welcome' => ['class' => WelcomeMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'account_exists' => ['class' => AccountExistsMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'password_reset' => ['class' => PasswordResetMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'bank_transfer' => ['class' => BankTransferInstructionsMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'bank_transfer_reminder' => ['class' => BankTransferReminderMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'payment_confirmed' => ['class' => PaymentConfirmedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'cash_on_delivery' => ['class' => CashOnDeliveryReceivedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'payment_failed' => ['class' => PaymentFailedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'bank_transfer_rejected' => ['class' => BankTransferRejectedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'delivery_date_changed' => ['class' => DeliveryDateChangedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'legal_notice' => ['class' => LegalNoticeMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'refund' => ['class' => RefundMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'return_status' => ['class' => ReturnStatusMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'return_shipment_reminder' => ['class' => ReturnShipmentReminderMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'otp_code' => ['class' => OtpCodeMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'invoice_issued' => ['class' => InvoiceIssuedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'measurement_updated' => ['class' => MeasurementUpdatedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'bank_transfer_expired' => ['class' => BankTransferExpiredMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'service_request_status' => ['class' => ServiceRequestStatusMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'payment_link' => ['class' => PaymentLinkMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'contact_received' => ['class' => ContactReceivedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'question_received' => ['class' => QuestionReceivedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'installation_completed' => ['class' => InstallationCompletedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'order_packed' => ['class' => OrderPackedMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'partial_shipment' => ['class' => PartialShipmentMail::class, 'kind' => 'transactional', 'internal' => false, 'logged_elsewhere' => false],
        'newsletter_welcome' => ['class' => NewsletterWelcomeMail::class, 'kind' => 'commercial', 'internal' => false, 'logged_elsewhere' => false],
    ];

    /**
     * Customer courtesy and staff notices a manager may switch off. Every other transactional template carries what the law or the
     * order itself needs (order, payment, invoice, return, account security, privacy), so it can never be switched off; a
     * commercial template can always be switched off (CK-028).
     */
    private const array SWITCHABLE = [
        'review_invite', 'review_reply', 'store_review_reply', 'question_answered', 'question_received', 'contact_received', 'welcome',
        'back_in_stock', 'newsletter_welcome', 'order_packed', 'partial_shipment', 'installation_completed', 'low_rating',
    ];

    /** Optional notices the manager has to switch on first: no row means off for these. */
    private const array OFF_BY_DEFAULT = ['order_packed', 'partial_shipment', 'newsletter_welcome'];

    /** Templates that carry codes, security or legal text: staff never add text to them. */
    private const array FIXED_TEXT = [
        'otp_code', 'password_reset', 'security_alert', 'account_exists', 'account_erased', 'privacy_request_verify', 'personal_data_ready',
        'newsletter_confirm', 'back_in_stock_confirm', 'legal_notice', 'delivery_receipt', 'purchase_order', 'backup_alert', 'staff_alert', 'low_rating',
    ];

    public function isSwitchable(string $key): bool
    {
        return isset(self::TEMPLATES[$key]) && (self::TEMPLATES[$key]['kind'] === 'commercial' || in_array($key, self::SWITCHABLE, true));
    }

    public function enabledByDefault(string $key): bool
    {
        return ! in_array($key, self::OFF_BY_DEFAULT, true);
    }

    /**
     * Whether staff may add their own text to the template (the fixed blocks stay as the code writes them).
     */
    public function isTextEditable(string $key): bool
    {
        return isset(self::TEMPLATES[$key]) && ! in_array($key, self::FIXED_TEXT, true);
    }

    /**
     * @return array<string, array{class: class-string<Mailable>, kind: string, internal: bool, logged_elsewhere: bool}>
     */
    public function all(): array
    {
        return self::TEMPLATES;
    }

    public function keyFor(string $mailableClass): ?string
    {
        foreach (self::TEMPLATES as $key => $template) {
            if ($template['class'] === $mailableClass) {
                return $key;
            }
        }

        return null;
    }

    public function kind(string $key): string
    {
        return self::TEMPLATES[$key]['kind'];
    }

    public function loggedElsewhere(string $key): bool
    {
        return self::TEMPLATES[$key]['logged_elsewhere'];
    }

    public function make(string $key, string $locale): Mailable
    {
        return match ($key) {
            'order_status' => new OrderStatusMail($this->sampleOrder($locale), OrderStatus::Shipped),
            'order_update' => new OrderUpdateMail($this->sampleOrder($locale), 'out_for_delivery', ['tracking' => 'SAMPLE123']),
            'purchase_order' => new PurchaseOrderMail('PO-2026-0001', '%PDF-sample'),
            'review_invite' => new ReviewInviteMail($locale, $this->onSite(app(StorePages::class)->pathWithId('review.form', self::SAMPLE_PUBLIC_ID, $locale)), $this->onSite(TokenPageUrl::path('unsubscribe', $locale))),
            'review_reply' => new ReviewReplyMail($locale, 'Example answer', $this->onSite(app(ContentUrl::class)->path(self::SAMPLE_SLUG, $locale))),
            'store_review_reply' => new StoreReviewReplyMail($locale, 'Example answer', $this->onSite(app(StorePages::class)->path('store.reviews', $locale))),
            'question_answered' => new QuestionAnsweredMail($locale, 'Example question?', 'Example answer', $this->onSite(app(ContentUrl::class)->path(self::SAMPLE_SLUG, $locale))),
            'back_in_stock_confirm' => new BackInStockConfirmMail($locale, str_repeat('a', 40), str_repeat('b', 40)),
            'back_in_stock' => new BackInStockMail($locale, $this->onSite(app(ContentUrl::class)->path(self::SAMPLE_SLUG, $locale)), 'example-cancel-token'),
            'abandoned_cart' => new AbandonedCartMail($locale, $this->onSite(app(StorePages::class)->path('cart', $locale)), $this->onSite(TokenPageUrl::path('unsubscribe', $locale)), app(AutomationSettings::class)->abandoned_cart_code_enabled ? $this->sampleRecoveryCode() : null),
            'dealer_application' => new DealerApplicationMail($locale, 'approved', 'Example Person', null),
            'personal_data_ready' => new PersonalDataReadyMail($locale, app(ExportLifetime::class)->hours()),
            'newsletter_confirm' => new NewsletterConfirmMail($locale, $this->onSite(NewsletterConfirmUrl::path($locale, self::SAMPLE_TOKEN))),
            'privacy_request_verify' => new PrivacyRequestVerifyMail($locale, $this->onSite(TokenPageUrl::path('privacy_verify', $locale, self::SAMPLE_TOKEN)), 48),
            // A staff notice is sent in the main language; a preview shows the language it is asked for.
            'backup_alert' => new BackupAlertMail('failed', 'db', 'Sample failure detail')->locale($locale),
            'low_rating' => new LowRatingMail(2, 'product', app(AdminLinks::class)->reviews(false))->locale($locale),
            'staff_alert' => new StaffAlertMail((string) __('staff_alerts.sample_alert', [], config()->string('app.locale')), app(AdminLinks::class)->stockAlerts(), (string) __('staff_alerts.open', [], config()->string('app.locale'))),
            'appointment' => new AppointmentMail($this->sampleAppointment($locale), 'confirmed'),
            'delivery_receipt' => new DeliveryReceiptMail($this->sampleAppointment($locale), ''),
            'account_erased' => new AccountErasedMail($locale),
            'security_alert' => new SecurityNoticeMail($locale, SecurityChange::Password, $this->onSite(app(CustomerPanelPaths::class)->account($locale))),
            'welcome' => new WelcomeMail($locale, 'Example Person', $this->onSite(app(CustomerPanelPaths::class)->account($locale))),
            'account_exists' => new AccountExistsMail($locale, $this->onSite(app(CustomerPanelPaths::class)->signIn($locale)), $this->onSite(app(CustomerPanelPaths::class)->passwordRequest($locale))),
            'password_reset' => new PasswordResetMail($locale, 'Example Person', $this->onSite(app(CustomerPanelPaths::class)->passwordReset($locale)), 60),
            'bank_transfer' => new BankTransferInstructionsMail($this->sampleOrder($locale), ['bank_name' => 'Example Bank', 'account_holder' => 'Example Ltd.', 'iban' => 'TR00 0000 0000 0000 0000 0000 00']),
            'bank_transfer_reminder' => new BankTransferReminderMail($this->sampleOrder($locale), ['bank_name' => 'Example Bank', 'account_holder' => 'Example Ltd.', 'iban' => 'TR00 0000 0000 0000 0000 0000 00']),
            'payment_confirmed' => new PaymentConfirmedMail($this->sampleOrder($locale)),
            'cash_on_delivery' => new CashOnDeliveryReceivedMail($this->sampleOrder($locale)),
            'payment_failed' => new PaymentFailedMail($this->sampleOrder($locale)),
            'bank_transfer_rejected' => new BankTransferRejectedMail($this->sampleOrder($locale), 5000),
            'delivery_date_changed' => new DeliveryDateChangedMail($this->sampleOrder($locale), now()->toDateString(), now()->addDays(self::SAMPLE_DELAY_DAYS)->toDateString(), (string) __('customer_notices.sample_reason', [], $locale)),
            'legal_notice' => new LegalNoticeMail(CustomerNotice::CannotFulfil, $locale, ['number' => $this->sampleOrder($locale)->order_number, 'reason' => (string) __('customer_notices.sample_reason', [], $locale), 'days' => (string) config()->integer('legal.periods.stockout_refund_days')]),
            'refund' => new RefundMail($this->sampleOrder($locale), 123400),
            'return_status' => new ReturnStatusMail($this->sampleOrder($locale), ReturnStatus::AwaitingShipment, null, '123456789012'),
            'return_shipment_reminder' => new ReturnShipmentReminderMail($this->sampleOrder($locale), '123456789012'),
            'otp_code' => new OtpCodeMail($locale, '123456', 10),
            'invoice_issued' => new InvoiceIssuedMail($this->sampleInvoice(), $this->sampleOrder($locale), $this->onSite(app(CustomerPanelPaths::class)->invoices($locale)), true),
            'measurement_updated' => new MeasurementUpdatedMail($this->sampleOrder($locale), [['name' => 'Example blind', 'from' => '1200 × 1500 mm', 'to' => '1235 × 1510 mm']], 4500, MeasurementUpdatedMail::STATE_UP),
            'bank_transfer_expired' => new BankTransferExpiredMail($this->sampleOrder($locale)),
            'payment_link' => new PaymentLinkMail($locale, 'Example Person', ['number' => '2026-000001'], $this->onSite('/')),
            'service_request_status' => new ServiceRequestStatusMail($locale, 'Example Person', ['status' => (string) __('customer.service.statuses.resolved', [], $locale)], $this->onSite(app(CustomerPanelPaths::class)->serviceRequests($locale))),
            'contact_received' => new ContactReceivedMail($locale, 'Example Person'),
            'question_received' => new QuestionReceivedMail($locale, 'Example question?'),
            'installation_completed' => new InstallationCompletedMail($this->sampleAppointment($locale), $this->onSite(app(StorePages::class)->pathWithId('review.form', self::SAMPLE_PUBLIC_ID, $locale))),
            'order_packed' => new OrderPackedMail($this->sampleOrder($locale)),
            'partial_shipment' => new PartialShipmentMail($this->sampleOrder($locale), '123456789012'),
            'newsletter_welcome' => new NewsletterWelcomeMail($locale, $this->onSite(TokenPageUrl::path('unsubscribe', $locale))),
            default => throw new \InvalidArgumentException('Unknown template '.$key),
        };
    }

    /**
     * Whether the template is about one order, so a preview may show a real one.
     */
    public function takesOrder(string $key): bool
    {
        $constructor = new \ReflectionClass(self::TEMPLATES[$key]['class'])->getConstructor();

        foreach ($constructor?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof \ReflectionNamedType && $type->getName() === Order::class) {
                return true;
            }
        }

        return false;
    }

    /**
     * Runs a callback in which the samples of an order template are built from a real order (the preview of a panel user who may see it).
     *
     * @template TResult
     *
     * @param  \Closure(): TResult  $callback
     * @return TResult
     */
    public function withOrder(?Order $order, \Closure $callback): mixed
    {
        $previous = $this->previewOrder;
        $this->previewOrder = $order;

        try {
            return $callback();
        } finally {
            $this->previewOrder = $previous;
        }
    }

    /**
     * A sample link on this shop's own address, built from the same path definitions the real mails use.
     */
    private function onSite(string $path): string
    {
        return SiteUrl::to($path);
    }

    /**
     * HTML of a template in one language, with the sample data.
     */
    public function html(string $key, string $locale): string
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            return $this->make($key, $locale)->render();
        } finally {
            app()->setLocale($previous);
        }
    }

    /**
     * The subject and the number of attachments of a template in one language, read the way a send builds them.
     *
     * @return array{subject: string, attachments: int}
     */
    public function header(string $key, string $locale): array
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $mailable = $this->make($key, $locale);
            // Rendering builds the message, so subject and attachments set while building are in place.
            $mailable->render();
            $subject = $mailable->subject !== '' ? $mailable->subject : (string) (method_exists($mailable, 'envelope') ? $mailable->envelope()->subject : '');
            $attachments = count($mailable->attachments) + count($mailable->rawAttachments) + (method_exists($mailable, 'attachments') ? count($mailable->attachments()) : 0);

            return ['subject' => $subject, 'attachments' => $attachments];
        } finally {
            app()->setLocale($previous);
        }
    }

    /**
     * An invented code with the value and validity the series is set to, so "Send test" shows the offer block as customers will see it.
     */
    private function sampleRecoveryCode(): RecoveryCode
    {
        $settings = app(AutomationSettings::class);
        $percent = $settings->abandoned_cart_code_type === 'percent';

        return new RecoveryCode(config()->string('automations.abandoned_cart_code_prefix').'SAMPLE00', CarbonImmutable::now()->addHours($settings->abandoned_cart_code_valid_hours), $percent ? 'percent' : 'fixed_amount', $percent ? $settings->abandoned_cart_code_percent_basis_points : $settings->abandoned_cart_code_fixed_minor);
    }

    /** The first number of the year in the shop's own prefix and format; nothing is stored and the counter does not move. */
    private function sampleOrderNumber(): string
    {
        return app(OrderNumberFormat::class)->compose(app(OrderSettings::class)->number_prefix, now()->year, 100000);
    }

    /**
     * An unsaved order that only carries what the mail reads.
     */
    private function sampleOrder(string $locale): Order
    {
        if ($this->previewOrder instanceof Order) {
            // The same row in the shown language; it is read, never saved.
            $real = Order::query()->where('id', $this->previewOrder->id)->firstOrFail();
            $real->setAttribute('locale', $locale);

            return $real;
        }

        $order = new Order;
        $order->forceFill(['order_number' => $this->sampleOrderNumber(), 'public_id' => Str::upper((string) Str::ulid()), 'locale' => $locale, 'status' => OrderStatus::Shipped, 'total_minor' => 123400, 'currency_code' => app(BaseCurrency::class)->code(), 'currency_exponent' => 2, 'payment_due_at' => now()->addDay()]);

        return $order;
    }

    /**
     * An unsaved document that only carries what the mail reads.
     */
    private function sampleInvoice(): Invoice
    {
        $invoice = new Invoice;
        $invoice->forceFill(['public_id' => Str::upper((string) Str::ulid()), 'kind' => 'sale', 'document_number' => 'ABC2026000000001', 'status' => 'issued', 'currency_code' => app(BaseCurrency::class)->code(), 'total_minor' => 123400, 'tax_minor' => 20567]);

        return $invoice;
    }

    /**
     * An unsaved appointment that only carries what the mail reads.
     */
    private function sampleAppointment(string $locale): Appointment
    {
        $appointment = new Appointment;
        $appointment->forceFill(['public_id' => Str::upper((string) Str::ulid()), 'kind' => 'measurement', 'contact_name' => 'Example Person', 'locale' => $locale, 'scheduled_start_at' => now()->addDays((int) config('notification_limits.sample_appointment_offset_days'))->setTime(10, 0), 'scheduled_end_at' => now()->addDays((int) config('notification_limits.sample_appointment_offset_days'))->setTime(11, 0)]);

        return $appointment;
    }

    public static function mask(string $address): string
    {
        [$local, $domain] = array_pad(explode('@', $address, 2), 2, '');

        return $domain === '' ? mb_substr($address, 0, 1).'***' : mb_substr($local, 0, 1).'***@'.$domain;
    }
}

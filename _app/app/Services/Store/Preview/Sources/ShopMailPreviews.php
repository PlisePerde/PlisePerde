<?php

declare(strict_types=1);

namespace App\Services\Store\Preview\Sources;

use App\Contracts\AdminLinks;
use App\Enums\SecurityChange;
use App\Mail\AccountErasedMail;
use App\Mail\AccountExistsMail;
use App\Mail\BackInStockConfirmMail;
use App\Mail\BackInStockMail;
use App\Mail\BackupAlertMail;
use App\Mail\BankTransferRejectedMail;
use App\Mail\CashOnDeliveryReceivedMail;
use App\Mail\DeliveryDateChangedMail;
use App\Mail\InstallationCompletedMail;
use App\Mail\LowRatingMail;
use App\Mail\OrderPackedMail;
use App\Mail\PartialShipmentMail;
use App\Mail\PasswordResetMail;
use App\Mail\PaymentFailedMail;
use App\Mail\PaymentLinkMail;
use App\Mail\PurchaseOrderMail;
use App\Mail\QuestionAnsweredMail;
use App\Mail\QuestionReceivedMail;
use App\Mail\ReviewInviteMail;
use App\Mail\ReviewReplyMail;
use App\Mail\SecurityNoticeMail;
use App\Mail\ServiceRequestStatusMail;
use App\Mail\StaffAlertMail;
use App\Mail\StoreReviewReplyMail;
use App\Mail\WelcomeMail;
use App\Models\Appointment;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\SiteUrl;
use App\Services\Routing\StorePages;
use App\Services\Routing\TokenPageUrl;
use App\Services\Store\Preview\PreviewSource;
use App\Services\Store\Preview\SampleRecords;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Str;

/**
 * Styleguide previews of the notice-style mails: purchase orders, questions, reviews, stock alerts, staff and backup alerts and
 * every mail drawn through the shared `simple-notice` template. Each Mailable is built the way the application builds it.
 */
final class ShopMailPreviews implements PreviewSource
{
    private const string PERSON = 'Ayşe Yılmaz';

    private const string TRACKING = '123456789012';

    private const string PUBLIC_ID = '00000000000000000000000000';

    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    public function mails(): array
    {
        return $this->customerMails() + $this->noticeMails() + $this->staffMails();
    }

    public function pdfs(): array
    {
        return [];
    }

    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    private function customerMails(): array
    {
        return [
            'purchase-order' => static fn (SampleRecords $s): Mailable => new PurchaseOrderMail('PO-2026-0001', '%PDF-sample'),
            'question-received' => fn (SampleRecords $s): Mailable => new QuestionReceivedMail($this->locale(), 'Perde ölçüsünü nasıl almalıyım?'),
            'question-answered' => fn (SampleRecords $s): Mailable => new QuestionAnsweredMail($this->locale(), 'Perde ölçüsünü nasıl almalıyım?', 'Pencere camının iç kenarından en ve boyu ölçmeniz yeterli.', $this->url('/')),
            // The answer to a question sent from the FAQ search (spec 097): the same mail with the site's own footer.
            'faq-question-answered' => fn (SampleRecords $s): Mailable => new QuestionAnsweredMail($this->locale(), 'Plise perde balkon kapısına takılır mı?', 'Balkon kapısında dikey sistem kullanılır; perde yana toplanır ve geçiş açık kalır.', $this->url('/'), site: true),
            'review-invite' => fn (SampleRecords $s): Mailable => new ReviewInviteMail($this->locale(), $this->reviewFormUrl(), $this->unsubscribeUrl()),
            'review-reply' => fn (SampleRecords $s): Mailable => new ReviewReplyMail($this->locale(), 'Yorumunuz için teşekkür ederiz.', $this->url('/')),
            'store-review-reply' => fn (SampleRecords $s): Mailable => new StoreReviewReplyMail($this->locale(), 'Geri bildiriminiz için teşekkür ederiz.', $this->url(app(StorePages::class)->path('store.reviews', $this->locale()))),
            'stock-alert' => fn (SampleRecords $s): Mailable => new BackInStockMail($this->locale(), $this->url('/'), 'sample-cancel-token'),
            'stock-alert--confirm' => fn (SampleRecords $s): Mailable => new BackInStockConfirmMail($this->locale(), str_repeat('a', 40), str_repeat('b', 40)),
        ];
    }

    /**
     * Every Mailable that draws the shared simple-notice template, one key each.
     *
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    private function noticeMails(): array
    {
        $account = fn (): string => $this->url(app(CustomerPanelPaths::class)->account($this->locale()));

        return [
            'simple-notice' => fn (SampleRecords $s): Mailable => new WelcomeMail($this->locale(), self::PERSON, $account()),
            'simple-notice--welcome' => fn (SampleRecords $s): Mailable => new WelcomeMail($this->locale(), self::PERSON, $account()),
            'simple-notice--account-erased' => fn (SampleRecords $s): Mailable => new AccountErasedMail($this->locale()),
            'simple-notice--account-exists' => fn (SampleRecords $s): Mailable => new AccountExistsMail($this->locale(), $this->url(app(CustomerPanelPaths::class)->signIn($this->locale())), $this->url(app(CustomerPanelPaths::class)->passwordRequest($this->locale()))),
            'simple-notice--password-reset' => fn (SampleRecords $s): Mailable => new PasswordResetMail($this->locale(), self::PERSON, $this->url(app(CustomerPanelPaths::class)->passwordReset($this->locale())), 60),
            'simple-notice--security-notice' => fn (SampleRecords $s): Mailable => new SecurityNoticeMail($this->locale(), SecurityChange::Password, $account()),
            'simple-notice--security-notice-email' => fn (SampleRecords $s): Mailable => new SecurityNoticeMail($this->locale(), SecurityChange::Email, $account()),
            'simple-notice--security-notice-phone' => fn (SampleRecords $s): Mailable => new SecurityNoticeMail($this->locale(), SecurityChange::Phone, $account()),
            'simple-notice--payment-failed' => fn (SampleRecords $s): Mailable => new PaymentFailedMail($s->order()),
            'simple-notice--cash-on-delivery-received' => fn (SampleRecords $s): Mailable => new CashOnDeliveryReceivedMail($s->order()),
            'simple-notice--bank-transfer-rejected' => fn (SampleRecords $s): Mailable => new BankTransferRejectedMail($s->order()),
            'simple-notice--bank-transfer-rejected-short' => fn (SampleRecords $s): Mailable => new BankTransferRejectedMail($s->order(), 5000),
            'simple-notice--delivery-date-changed' => fn (SampleRecords $s): Mailable => new DeliveryDateChangedMail($s->order(), now()->toDateString(), now()->addDays(3)->toDateString(), 'Üretimde yoğunluk yaşandı.'),
            'simple-notice--order-packed' => fn (SampleRecords $s): Mailable => new OrderPackedMail($s->order()),
            'simple-notice--partial-shipment' => fn (SampleRecords $s): Mailable => new PartialShipmentMail($s->order(), self::TRACKING),
            'simple-notice--installation-completed' => fn (SampleRecords $s): Mailable => new InstallationCompletedMail($this->appointment(), $this->reviewFormUrl()),
            'simple-notice--installation-completed-no-link' => fn (SampleRecords $s): Mailable => new InstallationCompletedMail($this->appointment(), null),
            'simple-notice--payment-link' => fn (SampleRecords $s): Mailable => new PaymentLinkMail($this->locale(), self::PERSON, ['number' => $s->order()->order_number], $this->url('/')),
            'simple-notice--service-request-status' => fn (SampleRecords $s): Mailable => new ServiceRequestStatusMail($this->locale(), self::PERSON, ['status' => (string) __('customer.service.statuses.resolved')], $this->url(app(CustomerPanelPaths::class)->serviceRequests($this->locale()))),
        ];
    }

    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    private function staffMails(): array
    {
        return [
            'staff-alert' => fn (SampleRecords $s): Mailable => new StaffAlertMail((string) __('staff_alerts.sample_alert'), app(AdminLinks::class)->stockAlerts(), (string) __('staff_alerts.open')),
            'staff-alert--low-rating' => fn (SampleRecords $s): Mailable => new LowRatingMail(2, 'product', app(AdminLinks::class)->reviews(false)),
            'backup-alert' => static fn (SampleRecords $s): Mailable => new BackupAlertMail('failed', 'db', 'Yedek dosyası yazılamadı: disk dolu.'),
            'backup-alert--unhealthy' => static fn (SampleRecords $s): Mailable => new BackupAlertMail('unhealthy', 'full', 'Son yedek 3 günden eski.'),
            'backup-alert--drive-failed' => static fn (SampleRecords $s): Mailable => new BackupAlertMail('drive_failed', 'files', 'Drive yüklemesi 403 döndürdü.'),
        ];
    }

    private function locale(): string
    {
        return app()->getLocale();
    }

    private function url(string $path): string
    {
        return SiteUrl::to($path);
    }

    private function reviewFormUrl(): string
    {
        return $this->url(app(StorePages::class)->pathWithId('review.form', self::PUBLIC_ID, $this->locale()));
    }

    private function unsubscribeUrl(): string
    {
        return $this->url(TokenPageUrl::path('unsubscribe', $this->locale()));
    }

    private function appointment(): Appointment
    {
        $appointment = new Appointment;
        $appointment->forceFill([
            'public_id' => Str::upper((string) Str::ulid()),
            'kind' => 'measurement',
            'contact_name' => self::PERSON,
            'locale' => $this->locale(),
            'scheduled_start_at' => now()->addDays(2)->setTime(10, 0),
            'scheduled_end_at' => now()->addDays(2)->setTime(11, 0),
        ]);

        return $appointment;
    }
}

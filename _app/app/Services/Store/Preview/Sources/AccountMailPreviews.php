<?php

declare(strict_types=1);

namespace App\Services\Store\Preview\Sources;

use App\Data\Automations\RecoveryCode;
use App\Enums\CustomerNotice;
use App\Mail\AbandonedCartMail;
use App\Mail\AppointmentMail;
use App\Mail\ContactReceivedMail;
use App\Mail\DealerApplicationMail;
use App\Mail\LegalNoticeMail;
use App\Mail\NewsletterConfirmMail;
use App\Mail\NewsletterWelcomeMail;
use App\Mail\OtpCodeMail;
use App\Mail\PersonalDataReadyMail;
use App\Mail\PrivacyRequestVerifyMail;
use App\Models\Appointment;
use App\Models\DealerApplication;
use App\Services\Newsletter\NewsletterConfirmUrl;
use App\Services\Privacy\ExportLifetime;
use App\Services\Routing\SiteUrl;
use App\Services\Routing\StorePages;
use App\Services\Routing\TokenPageUrl;
use App\Services\Store\Preview\PreviewSource;
use App\Services\Store\Preview\SampleRecords;
use App\Settings\AutomationSettings;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Str;

/**
 * Previews of the account, contact, newsletter and privacy mails: one key per template, and a variant for every message a
 * template shows (appointment events, dealer statuses, customer notices, one-time code with a link).
 */
final class AccountMailPreviews implements PreviewSource
{
    private const string SAMPLE_TOKEN = 'SAMPLE';

    private const string SAMPLE_NAME = 'Example Person';

    private const int SAMPLE_CODE_MINUTES = 10;

    private const int SAMPLE_VERIFY_HOURS = 48;

    private const int SAMPLE_APPOINTMENT_OFFSET_DAYS = 3;

    private const array APPOINTMENT_EVENTS = ['confirmed', 'requested', 'rescheduled', 'reminder', 'cancelled'];

    private const array DEALER_STATUSES = ['approved', 'received', 'info_requested', 'rejected'];

    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    public function mails(): array
    {
        $locale = static fn (): string => app()->getLocale();

        $mails = [
            'abandoned-cart' => fn (): Mailable => new AbandonedCartMail($locale(), $this->site(app(StorePages::class)->path('cart', $locale())), $this->unsubscribe($locale())),
            'abandoned-cart--code' => fn (): Mailable => new AbandonedCartMail($locale(), $this->site(app(StorePages::class)->path('cart', $locale())), $this->unsubscribe($locale()), $this->recoveryCode()),
            'contact-received' => fn (): Mailable => new ContactReceivedMail($locale(), self::SAMPLE_NAME),
            'dealer-application' => fn (): Mailable => $this->dealer('approved'),
            'newsletter-confirm' => fn (): Mailable => new NewsletterConfirmMail($locale(), $this->site(NewsletterConfirmUrl::path($locale(), self::SAMPLE_TOKEN))),
            'newsletter-welcome' => fn (): Mailable => new NewsletterWelcomeMail($locale(), $this->unsubscribe($locale())),
            'otp-code' => fn (): Mailable => new OtpCodeMail($locale(), '123456', self::SAMPLE_CODE_MINUTES),
            'otp-code--link' => fn (): Mailable => new OtpCodeMail($locale(), '123456', self::SAMPLE_CODE_MINUTES, $this->site('/')),
            'personal-data-ready' => fn (): Mailable => new PersonalDataReadyMail($locale(), app(ExportLifetime::class)->hours()),
            'privacy-request-verify' => fn (): Mailable => new PrivacyRequestVerifyMail($locale(), $this->site(TokenPageUrl::path('privacy_verify', $locale(), self::SAMPLE_TOKEN)), self::SAMPLE_VERIFY_HOURS),
        ];

        $mails['appointment'] = $mails['appointment--confirmed'] = fn (): Mailable => $this->appointment('confirmed');

        foreach (array_diff(self::APPOINTMENT_EVENTS, ['confirmed']) as $event) {
            $mails['appointment--'.$event] = fn (): Mailable => $this->appointment($event);
        }

        foreach (self::DEALER_STATUSES as $status) {
            $mails['dealer-application--'.$status] = fn (): Mailable => $this->dealer($status);
        }

        foreach (CustomerNotice::cases() as $notice) {
            $mails['customer-notice--'.str_replace('_', '-', $notice->value)] = fn (): Mailable => $this->notice($notice);
        }

        $mails['customer-notice'] = $mails['customer-notice--cannot-fulfil'];

        return $mails;
    }

    /**
     * @return array<string, never>
     */
    public function pdfs(): array
    {
        return [];
    }

    private function site(string $path): string
    {
        return SiteUrl::to($path);
    }

    private function unsubscribe(string $locale): string
    {
        return $this->site(TokenPageUrl::path('unsubscribe', $locale));
    }

    private function recoveryCode(): RecoveryCode
    {
        $settings = app(AutomationSettings::class);
        $percent = $settings->abandoned_cart_code_type === 'percent';

        return new RecoveryCode(
            config()->string('automations.abandoned_cart_code_prefix').'SAMPLE00',
            CarbonImmutable::now()->addHours($settings->abandoned_cart_code_valid_hours),
            $percent ? 'percent' : 'fixed_amount',
            $percent ? $settings->abandoned_cart_code_percent_basis_points : $settings->abandoned_cart_code_fixed_minor,
        );
    }

    private function dealer(string $status): DealerApplicationMail
    {
        $note = in_array($status, [DealerApplication::INFO_REQUESTED, 'rejected'], true) ? (string) __('customer_notices.sample_reason') : null;

        return new DealerApplicationMail(app()->getLocale(), $status, self::SAMPLE_NAME, $note, $status === 'approved' ? 'BAY-0001' : null);
    }

    private function notice(CustomerNotice $notice): LegalNoticeMail
    {
        $replace = [
            'number' => '2026-000001',
            'reason' => (string) __('customer_notices.sample_reason'),
            'days' => (string) config()->integer('legal.periods.stockout_refund_days'),
            'answer' => (string) __('customer_notices.sample_reason'),
        ];

        return new LegalNoticeMail($notice, app()->getLocale(), $replace, $notice === CustomerNotice::CannotFulfil ? $this->site('/') : null);
    }

    private function appointment(string $event): AppointmentMail
    {
        $start = now()->addDays(self::SAMPLE_APPOINTMENT_OFFSET_DAYS)->setTime(10, 0);

        $appointment = new Appointment;
        $appointment->forceFill([
            'public_id' => Str::upper((string) Str::ulid()),
            'kind' => 'measurement',
            'contact_name' => self::SAMPLE_NAME,
            'locale' => app()->getLocale(),
            'scheduled_start_at' => $start,
            'scheduled_end_at' => $start->copy()->addHour(),
        ]);

        return new AppointmentMail($appointment, $event);
    }
}

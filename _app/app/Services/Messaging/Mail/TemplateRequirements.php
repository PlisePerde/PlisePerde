<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

/**
 * What each e-mail template needs before it may leave: every text of its language groups in the recipient's language,
 * with no silent fall back (BLD-13, BLD-14), and every required value filled (BLD-15). Internal staff alerts are
 * written for the admin language and are not checked.
 */
final readonly class TemplateRequirements
{
    /**
     * @var array<string, array{texts: list<string>, variables: list<string>}>
     */
    private const array RULES = [
        'order_status' => ['texts' => ['mail.order'], 'variables' => ['brand', 'number', 'status', 'link']],
        'review_invite' => ['texts' => ['mail.review_invite'], 'variables' => ['brand', 'link', 'unsubscribeLink']],
        'back_in_stock_confirm' => ['texts' => ['mail.stock'], 'variables' => ['brand', 'link', 'cancelLink']],
        'back_in_stock' => ['texts' => ['mail.stock'], 'variables' => ['brand', 'link', 'cancelLink']],
        'abandoned_cart' => ['texts' => ['mail.abandoned_cart'], 'variables' => ['brand', 'link', 'unsubscribeLink']],
        'dealer_application' => ['texts' => ['mail.dealer'], 'variables' => ['brand', 'status', 'name']],
        'personal_data_ready' => ['texts' => ['mail.privacy'], 'variables' => ['brand', 'hours', 'url']],
        'newsletter_confirm' => ['texts' => ['newsletter.mail'], 'variables' => ['brand', 'url']],
        'privacy_request_verify' => ['texts' => ['privacy_request.mail'], 'variables' => ['brand', 'url']],
        'appointment' => ['texts' => ['mail.appointment', 'mail.customer_service'], 'variables' => ['brand', 'name', 'event']],
        'delivery_receipt' => ['texts' => ['mail.delivery_receipt', 'mail.appointment.hello', 'mail.customer_service'], 'variables' => ['brand', 'name']],
        'welcome' => ['texts' => ['mail.welcome', 'mail.common'], 'variables' => ['brand', 'body', 'url']],
        'account_exists' => ['texts' => ['mail.account_exists', 'mail.common'], 'variables' => ['brand', 'body', 'url']],
        'password_reset' => ['texts' => ['mail.password_reset', 'mail.common'], 'variables' => ['brand', 'body', 'url']],
        'bank_transfer' => ['texts' => ['mail.bank_transfer', 'bank_transfer_whatsapp', 'mail.order.view', 'mail.order.footer'], 'variables' => ['brand', 'number', 'amount', 'account', 'link']],
        'bank_transfer_reminder' => ['texts' => ['automation_mail.bank_transfer_reminder', 'bank_transfer_whatsapp', 'mail.bank_transfer', 'mail.order.view', 'mail.order.footer'], 'variables' => ['brand', 'number', 'amount', 'account', 'link']],
        'payment_confirmed' => ['texts' => ['automation_mail.payment_confirmed', 'mail.order.view', 'mail.order.footer'], 'variables' => ['brand', 'number', 'amount', 'link']],
        'payment_failed' => ['texts' => ['payment_notice.payment_failed', 'payment_notice.greeting', 'payment_notice.view_order', 'mail.order.footer'], 'variables' => ['brand', 'body', 'url']],
        'refund' => ['texts' => ['mail.refund', 'mail.order.view', 'mail.order.footer'], 'variables' => ['brand', 'number', 'amount', 'link']],
        'otp_code' => ['texts' => ['mail.otp'], 'variables' => ['brand', 'code', 'minutes']],
        'invoice_issued' => ['texts' => ['invoice_mail'], 'variables' => ['brand', 'orderNumber', 'amount', 'link']],
        'bank_transfer_expired' => ['texts' => ['mail.order.payment_expired', 'mail.order.view', 'mail.order.footer'], 'variables' => ['brand', 'number', 'link']],
        'security_alert' => ['texts' => ['customer_identity.notice', 'mail.common'], 'variables' => ['brand', 'body', 'url']],
        'return_status' => ['texts' => ['returns.mail'], 'variables' => ['brand', 'number', 'step', 'link']],
        'payment_link' => ['texts' => ['notice_mail.payment_link', 'mail.common'], 'variables' => ['brand', 'body', 'url']],
        'service_request_status' => ['texts' => ['notice_mail.service_request_status', 'mail.common'], 'variables' => ['brand', 'body', 'url']],
        'question_answered' => ['texts' => ['review_mail.question'], 'variables' => ['brand', 'question', 'answer']],
        'review_reply' => ['texts' => ['review_mail.reply'], 'variables' => ['brand', 'reply']],
        'store_review_reply' => ['texts' => ['review_mail.store_reply'], 'variables' => ['brand', 'reply']],
        'order_update' => ['texts' => ['order_updates'], 'variables' => ['brand', 'body', 'link']],
        'delivery_date_changed' => ['texts' => ['payment_notice.delivery_date', 'payment_notice.greeting', 'payment_notice.view_order', 'mail.order.footer'], 'variables' => ['brand', 'body', 'url']],
        'cash_on_delivery' => ['texts' => ['payment_notice.cash_on_delivery', 'payment_notice.greeting', 'payment_notice.view_order', 'mail.order.footer'], 'variables' => ['brand', 'body', 'url']],
        'bank_transfer_rejected' => ['texts' => ['payment_notice.transfer_rejected', 'payment_notice.greeting', 'payment_notice.view_order', 'mail.order.footer'], 'variables' => ['brand', 'body', 'url']],
        'return_shipment_reminder' => ['texts' => ['returns.mail.shipment_reminder'], 'variables' => ['brand', 'number', 'code', 'link']],
        'legal_notice' => ['texts' => ['customer_notices'], 'variables' => ['brand', 'heading', 'body']],
        'account_erased' => ['texts' => ['customer_identity.erased', 'mail.common'], 'variables' => ['brand', 'body']],
        'measurement_updated' => ['texts' => ['measurement.mail', 'mail.order.view', 'mail.order.footer'], 'variables' => ['brand', 'number', 'lines', 'link']],
        'contact_received' => ['texts' => ['received_mail.contact', 'mail.appointment.hello', 'mail.customer_service'], 'variables' => ['brand', 'name']],
        'question_received' => ['texts' => ['received_mail.question'], 'variables' => ['brand', 'question']],
        'installation_completed' => ['texts' => ['optional_mail.installation', 'mail.appointment.hello', 'payment_notice.greeting'], 'variables' => ['brand', 'body']],
        'order_packed' => ['texts' => ['optional_mail.packed', 'payment_notice.greeting', 'payment_notice.view_order', 'mail.order.footer'], 'variables' => ['brand', 'number', 'body', 'url']],
        'partial_shipment' => ['texts' => ['optional_mail.partial', 'payment_notice.greeting', 'payment_notice.view_order', 'mail.order.footer'], 'variables' => ['brand', 'number', 'tracking', 'body', 'url']],
        'newsletter_welcome' => ['texts' => ['optional_mail.newsletter_welcome'], 'variables' => ['brand', 'unsubscribeLink']],
    ];

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys(self::RULES);
    }

    /**
     * @return list<string> the values a message of this template needs
     */
    public function variablesOf(string $templateKey): array
    {
        return self::RULES[$templateKey]['variables'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $data  the view data of the message
     * @return string|null the first required value that is missing or empty
     */
    public function missingVariable(string $templateKey, array $data): ?string
    {
        foreach (self::RULES[$templateKey]['variables'] ?? [] as $name) {
            $value = $data[$name] ?? null;

            if ($value === null || $value === [] || (is_string($value) && trim($value) === '')) {
                return $name;
            }
        }

        return null;
    }

    /**
     * A language is ready when its files hold every text the reference language holds for the template.
     */
    public function isReadyIn(string $templateKey, string $locale): bool
    {
        $groups = self::RULES[$templateKey]['texts'] ?? [];

        if ($groups === []) {
            return true;
        }

        $reference = config()->string('store_pages.default_locale');

        foreach ($groups as $group) {
            foreach ($this->leaves($group, $reference) as $leaf) {
                if (! Lang::hasForLocale($leaf, $locale)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private function leaves(string $group, string $locale): array
    {
        $value = Lang::get($group, [], $locale, false);

        return is_array($value) ? array_map(static fn (string $key): string => $group.'.'.$key, array_keys(Arr::dot($value))) : [$group];
    }
}

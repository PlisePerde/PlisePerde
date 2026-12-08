<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Services\Identity\EmailKey;
use Illuminate\Support\Facades\DB;

/**
 * The writer of e-mail rows in `message_logs`; the body is never stored (BLD-48), the recipient only masked, and the
 * provider is the mailer actually configured.
 */
final readonly class EmailMessageLog
{
    public function __construct(private MessageLogWriter $writer) {}

    /**
     * @param  array<string, mixed>  $columns  status specific columns such as `status`, `sent_at`, `error_code`
     */
    public function write(string $purpose, string $templateKey, string $locale, ?string $address, array $columns, ?string $dedupKey = null, ?string $orderPublicId = null): void
    {
        $order = $orderPublicId === null ? [] : ['order_id' => DB::table('orders')->where('public_id', $orderPublicId)->value('id')];
        // The row can be found from the customer's own history when the address belongs to an account (T3A-016).
        $user = $address === null ? [] : ['user_id' => DB::table('users')->where('email_key', EmailKey::of($address))->value('id')];

        $this->writer->write([
            'channel' => 'email', 'purpose' => $purpose, 'template_key' => $templateKey, 'locale' => $locale,
            'recipient_key' => null, 'recipient_masked' => $address === null ? null : NotificationTemplates::mask($address),
            'provider' => config()->string('mail.default'), ...$order, ...$user, ...$columns,
        ], $dedupKey);
    }
}

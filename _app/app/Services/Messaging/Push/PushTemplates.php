<?php

declare(strict_types=1);

namespace App\Services\Messaging\Push;

use App\Data\Messaging\PushMessage;
use App\Exceptions\Messaging\BrokenTemplateException;
use Illuminate\Support\Facades\Lang;

/**
 * The texts of the store app's notifications: a title and a line in `lang/{locale}/push.php` per template, the same keys as
 * the SMS texts. Like every message, a text with a missing language or variable is never produced and never falls back to
 * another language (BLD-13 to BLD-15); the push carries no IBAN or other payment detail, because a lock screen is public.
 */
final class PushTemplates
{
    /**
     * @var array<string, list<string>> template key => variables the text may use
     */
    private const array TEMPLATES = [
        'order_received' => ['brand', 'number'],
        'order_shipped' => ['brand', 'number'],
        'order_cancelled' => ['brand', 'number'],
        'order_in_production' => ['brand', 'number'],
        'bank_transfer_instructions' => ['brand', 'number', 'amount'],
        'bank_transfer_expired' => ['brand', 'number'],
        'payment_failed' => ['brand', 'number'],
        'delivery_date_changed' => ['brand', 'number', 'date'],
        'return_status' => ['brand', 'number', 'status'],
    ];

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys(self::TEMPLATES);
    }

    public function has(string $key): bool
    {
        return isset(self::TEMPLATES[$key]);
    }

    /**
     * @param  array<string, scalar>  $variables
     *
     * @throws BrokenTemplateException
     */
    public function render(string $key, string $locale, array $variables, ?string $url = null): PushMessage
    {
        $allowed = self::TEMPLATES[$key] ?? throw BrokenTemplateException::unknownTemplate($key);

        foreach (['title', 'body'] as $part) {
            if (! Lang::has('push.'.$key.'.'.$part, $locale, false)) {
                throw BrokenTemplateException::missingLanguage($key, $locale);
            }
        }

        $values = [];

        foreach ($allowed as $name) {
            if (! isset($variables[$name]) || $variables[$name] === '') {
                throw BrokenTemplateException::undefinedVariable($key, $name);
            }

            $values[$name] = (string) $variables[$name];
        }

        return new PushMessage(
            (string) __('push.'.$key.'.title', $values, $locale),
            (string) __('push.'.$key.'.body', $values, $locale),
            $url,
        );
    }
}

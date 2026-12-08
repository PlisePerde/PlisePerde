<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Exceptions\Messaging\BrokenTemplateException;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Lang;

/**
 * The SMS texts of the shop (T-2.12.05, BLD-30). Like e-mail templates, the kind of every text is fixed here in code and the
 * words live in `lang/{locale}/sms.php`. A text with a missing variable, a missing language version or leftover placeholder
 * is never produced (OTM-08, OTM-09): there is no silent fall back to another language.
 */
final class SmsTemplates
{
    /**
     * @var array<string, array{kind: string, variables: list<string>}>
     */
    private const array TEMPLATES = [
        'order_shipped' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'link']],
        'payment_link' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'link']],
        'order_delivered' => ['kind' => 'transactional', 'variables' => ['brand', 'number']],
        'order_received' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'link']],
        'order_cancelled' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'link']],
        'bank_transfer_instructions' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'amount', 'iban']],
        'bank_transfer_expired' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'link']],
        'appointment_status' => ['kind' => 'transactional', 'variables' => ['brand', 'status', 'when']],
        'bank_transfer_reminder' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'amount', 'iban', 'due']],
        'appointment_reminder' => ['kind' => 'transactional', 'variables' => ['brand', 'when']],
        'order_in_production' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'link']],
        'payment_failed' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'link']],
        'delivery_date_changed' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'date', 'link']],
        'return_status' => ['kind' => 'transactional', 'variables' => ['brand', 'number', 'status', 'link']],
        'abandoned_cart' => ['kind' => 'commercial', 'variables' => ['brand', 'link', 'stop']],
        'abandoned_cart_code' => ['kind' => 'commercial', 'variables' => ['brand', 'link', 'stop', 'value', 'code', 'until']],
    ];

    /**
     * Invented values for previews and test sends; never customer data.
     */
    private const array SAMPLE = ['brand' => 'Example', 'number' => 'EX-2026-000001', 'link' => 'https://example.test/s', 'amount' => '1.234,00 TL', 'iban' => 'TR00 0000 0000 0000 0000 0000 00', 'due' => '10.06.2026 10:00', 'when' => '10.06.2026 10:00', 'stop' => 'https://example.test/x', 'value' => '%10', 'code' => 'SAMPLE-CODE', 'until' => '10.06.2026 10:00', 'status' => 'confirmed', 'date' => '17.06.2026'];

    public function sample(string $key, string $locale): string
    {
        $values = self::SAMPLE;
        $values['brand'] = app(GeneralSettings::class)->brand_name;

        return $this->render($key, $locale, $values);
    }

    /**
     * @return array<string, array{kind: string, variables: list<string>}>
     */
    public function all(): array
    {
        return self::TEMPLATES;
    }

    public function kind(string $key): string
    {
        return self::TEMPLATES[$key]['kind'] ?? throw BrokenTemplateException::unknownTemplate($key);
    }

    /**
     * @param  array<string, scalar>  $variables
     *
     * @throws BrokenTemplateException
     */
    public function render(string $key, string $locale, array $variables): string
    {
        $definition = self::TEMPLATES[$key] ?? throw BrokenTemplateException::unknownTemplate($key);

        if (! Lang::hasForLocale('sms.'.$key, $locale)) {
            throw BrokenTemplateException::missingLanguage($key, $locale);
        }

        foreach ($definition['variables'] as $name) {
            if (! array_key_exists($name, $variables) || trim((string) $variables[$name]) === '') {
                throw BrokenTemplateException::undefinedVariable($key, $name);
            }
        }

        $text = trim((string) __('sms.'.$key, array_map(strval(...), $variables), $locale));
        $problem = TemplateProblems::find($text);

        if ($problem !== null) {
            throw BrokenTemplateException::brokenText($key, $problem);
        }

        return $text;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Lang;

/**
 * One record of the personal data export as the rows the PDF prints (KVKK m. 11, GDPR m. 15): a field name in the member's
 * language instead of the column name, amounts as money instead of minor units, moments on the shop's clock instead of raw UTC
 * text, and nested records as readable lines instead of JSON. The JSON file keeps the raw values.
 */
final readonly class PersonalDataPdfRows
{
    private const string MINOR_SUFFIX = '_minor';

    private const string MOMENT_SUFFIX = '_at';

    private const string EMPTY = '—';

    private const string FIELD_SEPARATOR = ' · ';

    public function __construct(private MoneyFormatter $money, private ShopClock $clock) {}

    /** @var list<string> the sections of the export the PDF prints, in order */
    public const array SECTIONS = ['addresses', 'orders', 'invoices', 'refunds', 'returns', 'service_requests', 'reviews', 'store_reviews', 'questions', 'favorites', 'stock_alerts', 'consents'];

    /**
     * The whole export as the PDF view reads it.
     *
     * @param  array<string, mixed>  $data  {@see PersonalDataExport::data()}
     * @return array{generatedAt: string, profile: list<array{label: string, value: string}>, sections: list<array{key: string, records: list<list<array{label: string, value: string}>>}>}
     */
    public function document(array $data, string $locale): array
    {
        return [
            'generatedAt' => $this->moment((string) $data['generated_at']),
            'profile' => $this->of((array) $data['profile'], $locale),
            'sections' => array_map(fn (string $section): array => [
                'key' => $section,
                'records' => array_values(array_map(fn (mixed $record): array => $this->of((array) $record, $locale), (array) ($data[$section] ?? []))),
            ], self::SECTIONS),
        ];
    }

    /**
     * @param  array<int|string, mixed>  $record
     * @return list<array{label: string, value: string}>
     */
    public function of(array $record, string $locale, ?string $currency = null): array
    {
        $currency = is_string($record['currency'] ?? null) ? $record['currency'] : $currency;
        $rows = [];

        foreach ($record as $key => $value) {
            $key = (string) $key;

            if ($key === 'currency' && $this->hasMoney($record)) {
                continue;
            }

            $rows[] = ['label' => $this->label($key, $locale), 'value' => $this->value($key, $value, $locale, $currency)];
        }

        return $rows;
    }

    /**
     * @param  array<int|string, mixed>  $record
     */
    private function hasMoney(array $record): bool
    {
        return array_any(array_keys($record), static fn (int|string $key): bool => str_ends_with((string) $key, self::MINOR_SUFFIX));
    }

    private function label(string $key, string $locale): string
    {
        $name = str_ends_with($key, self::MINOR_SUFFIX) ? substr($key, 0, -strlen(self::MINOR_SUFFIX)) : $key;

        return Lang::has('personal_data_fields.'.$name, $locale) ? (string) __('personal_data_fields.'.$name, [], $locale) : $name;
    }

    private function value(string $key, mixed $value, string $locale, ?string $currency): string
    {
        return match (true) {
            in_array($value, [null, '', []], true) => self::EMPTY,
            is_array($value) => $this->nested($value, $locale, $currency),
            is_bool($value) => $value ? '✓' : self::EMPTY,
            str_ends_with($key, self::MINOR_SUFFIX) && is_numeric($value) && $currency !== null => $this->money->formatMinor((int) $value, $currency, $locale, exact: true),
            str_ends_with($key, self::MOMENT_SUFFIX) && is_string($value) => $this->moment($value),
            $key === 'status' && is_string($value) && Lang::has('order_statuses.'.$value, $locale) => (string) __('order_statuses.'.$value, [], $locale),
            default => (string) $value,
        };
    }

    /**
     * A list of records (items, addresses) is one line each; a single record is one line of its own fields.
     *
     * @param  array<int|string, mixed>  $value
     */
    private function nested(array $value, string $locale, ?string $currency): string
    {
        if (array_is_list($value) && array_all($value, static fn (mixed $entry): bool => is_array($entry))) {
            return implode("\n", array_map(fn (array $entry): string => $this->line($entry, $locale, $currency), $value));
        }

        return array_is_list($value)
            ? implode(self::FIELD_SEPARATOR, array_map(static fn (mixed $entry): string => is_scalar($entry) ? (string) $entry : '', $value))
            : $this->line($value, $locale, $currency);
    }

    /**
     * @param  array<int|string, mixed>  $record
     */
    private function line(array $record, string $locale, ?string $currency): string
    {
        $parts = [];

        foreach ($this->of($record, $locale, $currency) as $row) {
            if ($row['value'] !== self::EMPTY) {
                $parts[] = $row['label'].': '.$row['value'];
            }
        }

        return implode(self::FIELD_SEPARATOR, $parts);
    }

    private function moment(string $value): string
    {
        $stamp = strtotime($value);

        return $stamp === false ? $value : $this->clock->panelDateTime(CarbonImmutable::createFromTimestampUTC($stamp));
    }
}

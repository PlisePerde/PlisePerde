<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Contracts\ExchangeRateProvider;
use App\Data\Regions\ExchangeRateQuote;
use App\Exceptions\Regions\FxProviderException;
use App\Settings\IntegrationSettings;
use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The Central Bank of Turkey's EVDS service: GET service/evds/series=…&startDate=DD-MM-YYYY&endDate=…&type=json with the key in
 * the `key` header (EVDS web service usage guide). The answer lists days; each item carries the series value under the series code
 * with dots turned into underscores, and days without a publication carry null. The newest non-empty value wins. The value is
 * read as text and turned into millionths, never through a float.
 */
final readonly class EvdsExchangeRateProvider implements ExchangeRateProvider
{
    private const int DENOMINATOR = 1_000_000;

    public function __construct(private IntegrationSettings $integrations) {}

    public function latest(string $currency, string $kind): ?ExchangeRateQuote
    {
        $key = (string) $this->integrations->tcmb_evds_api_key;

        if ($key === '') {
            throw FxProviderException::notConfigured();
        }

        $template = config()->array('fx.evds.series')[$kind] ?? null;

        if (! is_string($template)) {
            throw FxProviderException::unreachable('unknown rate kind '.$kind);
        }

        $series = str_replace('{currency}', $currency, $template);
        $today = Carbon::now(config()->string('fx.timezone'));
        $url = config()->string('fx.evds.base_url').'series='.$series.'&startDate='.$today->copy()->subDays(config()->integer('fx.evds.lookback_days'))->format('d-m-Y').'&endDate='.$today->format('d-m-Y').'&type=json';

        try {
            $response = Http::withHeaders(['key' => $key])->timeout(config()->integer('fx.evds.timeout_seconds'))->get($url);
        } catch (Throwable $exception) {
            throw FxProviderException::unreachable($exception->getMessage());
        }

        if (! $response->successful()) {
            throw FxProviderException::unreachable('HTTP '.$response->status());
        }

        $items = $response->json('items');

        if (! is_array($items)) {
            throw FxProviderException::unreachable('no items list in the answer');
        }

        $field = str_replace('.', '_', $series);
        $newest = null;

        foreach ($items as $item) {
            if (! is_array($item) || ! isset($item['Tarih'], $item[$field]) || ! is_scalar($item[$field])) {
                continue;
            }

            try {
                $date = Carbon::createFromFormat('d-m-Y', (string) $item['Tarih'], config()->string('fx.timezone'));
            } catch (InvalidFormatException) {
                // Carbon 3 throws on a malformed date instead of returning null: one bad row must not drop the whole run.
                continue;
            }

            $millionths = ManualFxRate::toMillionths((string) $item[$field], true);

            if (! $date instanceof CarbonInterface || $millionths === null) {
                continue;
            }

            if (! $newest instanceof ExchangeRateQuote || $date->format('Y-m-d') > $newest->rateDate) {
                $newest = new ExchangeRateQuote($millionths, self::DENOMINATOR, $date->format('Y-m-d'));
            }
        }

        return $newest;
    }
}

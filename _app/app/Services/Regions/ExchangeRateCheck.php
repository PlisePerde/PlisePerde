<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Contracts\ExchangeRateProvider;
use App\Data\Regions\ExchangeRateQuote;
use App\Enums\FxRateSource;
use App\Exceptions\Regions\FxProviderException;
use App\Services\Invoicing\ProviderMessageRedactor;
use App\Services\Localization\ShopClock;
use App\Settings\RegionSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Whether the exchange rate source answers with the stored key, and when it last did (CO-04). The test stores nothing.
 */
final readonly class ExchangeRateCheck
{
    /** A currency the source publishes every business day. */
    private const string PROBE_CURRENCY = 'USD';

    public function __construct(private ExchangeRateProvider $provider, private RegionSettings $regions) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function test(): array
    {
        try {
            $quote = $this->provider->latest(self::PROBE_CURRENCY, $this->regions->fx_rate_type ?? config()->string('fx.default_rate_kind'));
        } catch (FxProviderException $exception) {
            return ['ok' => false, 'message' => (string) __('order_ops.connections.fx_failed', ['detail' => ProviderMessageRedactor::redact($exception->getMessage())])];
        }

        return $quote instanceof ExchangeRateQuote
            ? ['ok' => true, 'message' => (string) __('order_ops.connections.fx_ok', ['date' => app(ShopClock::class)->displayDate($quote->rateDate)])]
            : ['ok' => false, 'message' => (string) __('order_ops.connections.fx_empty')];
    }

    public function lastReadLine(): string
    {
        $last = DB::table('fx_rates')->where('source', FxRateSource::TcmbEvds->value)->max('fetched_at');

        return $last === null
            ? (string) __('order_ops.connections.fx_never')
            : (string) __('order_ops.connections.fx_last', ['when' => app(ShopClock::class)->panelDateTime(Carbon::parse((string) $last, 'UTC'))]);
    }
}

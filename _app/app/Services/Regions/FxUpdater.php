<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Contracts\ExchangeRateProvider;
use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Data\Regions\ExchangeRateQuote;
use App\Enums\FxRateSource;
use App\Enums\StaffRole;
use App\Exceptions\Regions\FxProviderException;
use App\Models\FxRate;
use App\Models\User;
use App\Services\Cache\CacheVersions;
use App\Services\Merchant\MerchantFeeds;
use App\Services\Settings\SettingsImpactMap;
use App\Settings\RegionSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Brings the exchange rates up to date (BLG-14..BLG-19): for every currency an active zone sells in, the newest published rate is
 * stored as an immutable row (one per pair, kind and rate date). When the source cannot be read the last rate keeps serving;
 * staff are warned once a day, and a rate older than `regions.fx_stale_after_hours` is marked stale, which closes the payment step
 * for that currency because checkout takes only rates that are not stale (BLG-15).
 */
final readonly class FxUpdater
{
    public function __construct(private BaseCurrency $baseCurrency, private RegionSettings $regions, private ExchangeRateProvider $provider, private SettingsImpactMap $impact, private CacheVersions $versions, private MerchantFeeds $feeds) {}

    /**
     * @return array{updated: int, failed: int, stale: int}
     */
    public function run(): array
    {
        $kind = $this->regions->fx_rate_type ?? config()->string('fx.default_rate_kind');
        $result = ['updated' => 0, 'failed' => 0, 'stale' => 0];

        foreach (DB::table('zones')->where('is_active', true)->where('currency_code', '<>', $this->baseCurrency->code())->distinct()->pluck('currency_code') as $currency) {
            $one = $this->refreshOne((string) $currency, $kind);
            $result['updated'] += $one['updated'];
            $result['failed'] += $one['failed'];
            $result['stale'] += $one['stale'];
        }

        return $result;
    }

    /**
     * One currency, now: used by the full run and by a visitor whose page needs a rate that is missing or from an earlier day.
     *
     * @return array{updated: int, failed: int, stale: int}
     */
    public function refreshOne(string $currency, ?string $kind = null): array
    {
        $kind ??= $this->regions->fx_rate_type ?? config()->string('fx.default_rate_kind');
        $result = ['updated' => 0, 'failed' => 0, 'stale' => 0];

        if ($this->fetchedToday($currency) || Cache::has($this->readKey($currency, $kind))) {
            return $result;
        }

        try {
            $quote = $this->provider->latest($currency, $kind);
        } catch (FxProviderException $exception) {
            $quote = null;
            $this->warn($currency, $exception->getMessage());
        }

        if ($quote instanceof ExchangeRateQuote) {
            // The source answered, even if it only repeated Friday's rate over a weekend: no second read until tomorrow.
            Cache::put($this->readKey($currency, $kind), true, now()->addDay());
        }

        if (! $quote instanceof ExchangeRateQuote) {
            $result['failed']++;
            $result['stale'] += $this->markStaleWhenOld($currency, $kind);
        } else {
            // A row is immutable once stored: the first value for a pair, kind and date stays, including an admin's manual one (BLG-19).
            $key = ['base_currency_code' => $currency, 'quote_currency_code' => $this->baseCurrency->code(), 'rate_kind' => $kind, 'rate_date' => $quote->rateDate];

            if (FxRate::query()->where($key)->exists()) {
                $result['updated'] += $this->confirm($key, $quote);
            } else {
                try {
                    FxRate::query()->create($key + ['rate_numerator' => $quote->numerator, 'rate_denominator' => $quote->denominator, 'source' => FxRateSource::TcmbEvds, 'fetched_at' => now(), 'is_stale' => false]);
                    $result['updated']++;
                } catch (UniqueConstraintViolationException) {
                    // A concurrent run or a manual entry stored this pair, kind and date first; the first value stays (BLG-19).
                }
            }
        }

        if ($result['updated'] > 0 || $result['stale'] > 0) {
            $this->refreshDependents();
        }

        return $result;
    }

    /**
     * The source repeating a rate it published before (a weekend or a long holiday) proves that this is still the latest one: its
     * read time moves forward, so the age limit counts from the last successful read. The stored values never change (BLG-19).
     *
     * @param  array<string, string>  $key
     */
    private function confirm(array $key, ExchangeRateQuote $quote): int
    {
        $row = FxRate::query()->where($key)->where('source', FxRateSource::TcmbEvds->value)->first();

        if (! $row instanceof FxRate || $row->rate_numerator !== $quote->numerator || $row->rate_denominator !== $quote->denominator) {
            return 0;
        }

        $wasStale = $row->is_stale;
        DB::table('fx_rates')->where('id', $row->id)->update(['fetched_at' => now(), 'is_stale' => false]);

        return $wasStale ? 1 : 0;
    }

    /**
     * A new or newly stale rate changes every foreign-currency price: the page and price caches are orphaned and the merchant feed
     * is rebuilt now instead of at its next due time (T-2.4.05.d). A feed failure never undoes the stored rate.
     */
    private function refreshDependents(): void
    {
        foreach ($this->impact->cachesFor('regions') as $cache) {
            $this->versions->bump($cache);
        }

        try {
            $this->feeds->refresh(true);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function readKey(string $currency, string $kind): string
    {
        return 'fx:read:'.$currency.':'.$kind.':'.now(config()->string('fx.timezone'))->toDateString();
    }

    /**
     * One successful read per currency and day is enough; a failed one is tried again on the next run.
     */
    private function fetchedToday(string $currency): bool
    {
        $start = now(config()->string('fx.timezone'))->startOfDay()->utc();

        return DB::table('fx_rates')->where('base_currency_code', $currency)->where('source', FxRateSource::TcmbEvds->value)->where('fetched_at', '>=', $start)->exists();
    }

    private function markStaleWhenOld(string $currency, string $kind): int
    {
        $limit = now()->subHours($this->regions->fx_stale_after_hours);

        return DB::table('fx_rates')->where('base_currency_code', $currency)->where('quote_currency_code', $this->baseCurrency->code())->where('rate_kind', $kind)->where('is_stale', false)->where('fetched_at', '<', $limit)->update(['is_stale' => true]);
    }

    private function warn(string $currency, string $detail): void
    {
        if (! Cache::add('fx:warned:'.$currency.':'.now()->toDateString(), true, now()->endOfDay())) {
            return;
        }

        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $user) {
            if (! $user->can('Update:FxRate')) {
                continue;
            }

            try {
                app(StaffInbox::class)->deliver($user, new StaffNotice((string) __('admin.regions.fx_update_failed', ['currency' => $currency], config()->string('app.locale')), StaffNoticeLevel::Warning));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        report(new FxProviderException($currency.': '.$detail));
    }
}

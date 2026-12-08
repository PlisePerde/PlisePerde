<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Enums\FxRateSource;
use App\Exceptions\Regions\FxRateException;
use App\Models\FxRate;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\TypedDecimal;
use App\Services\Merchant\MerchantFeeds;
use App\Settings\RegionSettings;
use DateTimeImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * An exchange rate typed by an admin (BLG-15): "1 EUR = 36,4210 TRY". Stored as an immutable row with source "manual"; the
 * resolver prefers the newest rate date and fetch time, so it takes over until the next published rate arrives (BLG-19).
 */
final readonly class ManualFxRate
{
    private const int DENOMINATOR = 1_000_000;

    public function __construct(private BaseCurrency $baseCurrency, private RegionSettings $regions, private AuditLogger $audit, private NewestFxRate $newest) {}

    /**
     * @return int|null the value in millionths; null when it is not a positive amount with at most six decimals
     */
    public static function toMillionths(string $text, bool $machineFormat = false): ?int
    {
        $text = $machineFormat ? TypedDecimal::fromMachine($text) : TypedDecimal::normalise($text);

        // The central bank pads its figures to eight decimals ("55.34460000"). Zeros at the end carry nothing; a real seventh
        // decimal is still refused, so no rate is ever rounded unnoticed.
        if ($machineFormat && $text !== null && str_contains($text, '.')) {
            $text = rtrim(rtrim($text, '0'), '.');
        }

        if ($text === null || preg_match('/^(\d{1,6})(?:\.(\d{1,6}))?$/', $text, $parts) !== 1) {
            return null;
        }

        $value = (int) $parts[1] * self::DENOMINATOR + (int) str_pad($parts[2] ?? '', 6, '0');

        return $value > 0 ? $value : null;
    }

    /**
     * How the typed value compares with the last stored rate of the currency, whatever its age.
     *
     * @return array{previous: int, change_basis_points: int, needs_confirmation: bool}|null null when nothing is stored yet
     */
    public function compare(string $foreignCurrency, int $millionths): ?array
    {
        $last = $this->newest->newestOfAnyAge($foreignCurrency);

        if (! $last instanceof FxRate || $last->rate_denominator < 1) {
            return null;
        }

        $previous = intdiv($last->rate_numerator * self::DENOMINATOR, $last->rate_denominator);

        if ($previous < 1) {
            return null;
        }

        $change = intdiv(($millionths - $previous) * 10000, $previous);

        return ['previous' => $previous, 'change_basis_points' => $change, 'needs_confirmation' => abs($change) > config()->integer('fx.manual_confirmation_basis_points')];
    }

    /**
     * The date of a stored rate that would keep being used over one entered for this day; null when the new one takes over.
     */
    public function newerDateThan(string $foreignCurrency, string $rateDate): ?string
    {
        $last = $this->newest->newestOfAnyAge($foreignCurrency);
        $stored = $last instanceof FxRate ? $last->rate_date->toDateString() : null;

        return $stored !== null && $stored > $rateDate ? $stored : null;
    }

    public function record(User $by, string $foreignCurrency, string $rate, string $rateDate, bool $confirmed = false): FxRate
    {
        $millionths = self::toMillionths($rate);

        if ($millionths === null || ! DB::table('currencies')->where('code', $foreignCurrency)->exists() || ! $this->isUsableDate($rateDate)) {
            throw FxRateException::invalid();
        }

        $comparison = $this->compare($foreignCurrency, $millionths);

        if (($comparison['needs_confirmation'] ?? false) && ! $confirmed) {
            throw FxRateException::needsConfirmation();
        }

        try {
            $stored = FxRate::query()->create([
                'base_currency_code' => $foreignCurrency, 'quote_currency_code' => $this->baseCurrency->code(), 'rate_kind' => $this->regions->fx_rate_type ?? config()->string('fx.default_rate_kind'),
                'rate_numerator' => $millionths, 'rate_denominator' => self::DENOMINATOR, 'rate_date' => $rateDate, 'source' => FxRateSource::Manual,
                'fetched_at' => now(), 'is_stale' => false, 'created_by_user_id' => $by->id,
            ]);
            // A rate typed by hand changes foreign prices like a fetched one, so the feeds follow (GMC-07).
            app(MerchantFeeds::class)->queue(0);
        } catch (UniqueConstraintViolationException) {
            throw FxRateException::alreadyRecorded();
        }

        $this->audit->record('fx_rate', 'created', 'Manual exchange rate entered', [
            'currency' => $foreignCurrency, 'rate_numerator' => $millionths, 'rate_denominator' => self::DENOMINATOR, 'rate_date' => $rateDate,
            'previous_rate_numerator' => $comparison['previous'] ?? null, 'change_basis_points' => $comparison['change_basis_points'] ?? null,
            'large_change_confirmed' => ($comparison['needs_confirmation'] ?? false) && $confirmed,
        ], $stored, $by);

        return $stored;
    }

    /**
     * A real calendar day in "Y-m-d" that is not in the future: a rate cannot be published for a day that has not come.
     */
    private function isUsableDate(string $rateDate): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $rateDate);

        return $date !== false && $date->format('Y-m-d') === $rateDate && $rateDate <= now(config()->string('fx.timezone'))->toDateString();
    }
}

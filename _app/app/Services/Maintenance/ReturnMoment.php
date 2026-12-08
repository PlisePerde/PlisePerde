<?php

declare(strict_types=1);

namespace App\Services\Maintenance;

use App\Settings\GeneralSettings;
use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Carbon;

/**
 * Reads the announced return time of the maintenance notice. The admin types it in the shop's own clock, so a value without an
 * offset is that local time; a value that carries an offset (ISO 8601 with `Z` or `+03:00`) keeps its own. Falls back to the
 * application timezone when the settings cannot be read (the 503 page must work without the database).
 */
final class ReturnMoment
{
    /**
     * @throws InvalidFormatException when the value is not a date
     */
    public static function parse(string $value): CarbonInterface
    {
        $zone = (string) rescue(static fn (): string => app(GeneralSettings::class)->timezone, config()->string('app.timezone'), false);

        return Carbon::parse($value, $zone)->setTimezone($zone);
    }
}

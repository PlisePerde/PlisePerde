<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * What a page or post editor stores about timing: a draft may carry a later publication time (it is then "scheduled"); any
 * other status clears it.
 */
final class PublicationSchedule
{
    public static function of(string $status, mixed $publishAt): ?CarbonInterface
    {
        if ($status !== PublicationStatus::Draft->value || $publishAt === null || $publishAt === '') {
            return null;
        }

        return $publishAt instanceof \DateTimeInterface ? Carbon::instance($publishAt) : Carbon::parse((string) $publishAt);
    }
}

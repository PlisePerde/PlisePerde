<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\HolidayKind;
use App\Exceptions\Production\HolidayEntryException;
use App\Models\Holiday;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * A year of holidays typed or pasted at once, one `date;name;kind` line each (docs/06-panels/blueprints/admin-work-calendar.md,
 * AN-02). Either every line is written or none is. Dates are never guessed: religious holidays move every year, so the person
 * who enters the list checks it against the official calendar.
 */
final readonly class HolidayBulkEntry
{
    private const int NAME_LIMIT = 100;

    /**
     * @return int the number of days written
     */
    public function write(string $text): int
    {
        $rows = $this->parse($text);

        DB::transaction(static function () use ($rows): void {
            foreach ($rows as $row) {
                Holiday::query()->create($row + ['is_half_day' => false, 'affects_production' => true, 'affects_shipping' => true, 'affects_installation' => true]);
            }
        });

        return count($rows);
    }

    /**
     * The days of one year moved to the next, as editable lines.
     */
    public function copyOf(int $year): string
    {
        $format = config()->string('regional.date_format');

        return Holiday::query()->whereBetween('holiday_date', [$year.'-01-01', $year.'-12-31'])->orderBy('holiday_date')->get()
            ->map(static fn (Holiday $holiday): string => $holiday->holiday_date->toImmutable()->addYearNoOverflow()->format($format).';'.$holiday->name.';'.$holiday->kind)
            ->implode("\n");
    }

    /**
     * @return list<array{holiday_date: string, name: string, kind: string}>
     */
    private function parse(string $text): array
    {
        $rows = [];
        $errors = [];
        $seen = [];

        foreach (preg_split('/\R/', $text) ?: [] as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $parts = array_map(trim(...), explode(';', $line));
            $date = $this->date($parts[0]);
            $name = $parts[1] ?? '';
            $kind = ($parts[2] ?? '') === '' ? HolidayKind::Public : $this->kind($parts[2]);
            $key = $date.'|'.$kind?->value;
            $error = match (true) {
                $date === null => 'date',
                $name === '' || mb_strlen($name) > self::NAME_LIMIT => 'name',
                ! $kind instanceof HolidayKind || count($parts) > 3 => 'kind',
                isset($seen[$key]) || Holiday::query()->whereDate('holiday_date', $date)->where('kind', $kind->value)->exists() => 'duplicate',
                default => null,
            };

            if ($error !== null) {
                $errors[$index + 1] = $error;

                continue;
            }

            $seen[$key] = true;
            $rows[] = ['holiday_date' => (string) $date, 'name' => $name, 'kind' => $kind->value];
        }

        if ($errors !== [] || $rows === []) {
            throw new HolidayEntryException($errors);
        }

        return $rows;
    }

    private function date(string $typed): ?string
    {
        $format = config()->string('regional.date_format');

        if (! CarbonImmutable::canBeCreatedFromFormat($typed, $format)) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!'.$format, $typed);

        // A date such as 31.02 would silently roll into the next month.
        return $date instanceof CarbonImmutable && $date->format($format) === $typed ? $date->toDateString() : null;
    }

    /**
     * The stored value or the name shown in the panel.
     */
    private function kind(string $typed): ?HolidayKind
    {
        return array_find(HolidayKind::cases(), static fn (HolidayKind $kind): bool => $typed === $kind->value || $typed === $kind->getLabel());
    }
}

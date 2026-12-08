<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\LightTransmission;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Services\Imports\SheetFile;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * Many values of one option group from a file (AG-05): `value_key`, `name_<language>` and optionally `colour_hex` and
 * `light_transmission_key`. Only new values are added, without a surcharge and switched off, so nothing reaches the shop
 * before a person has looked at it. One bad line and nothing is written.
 */
final readonly class OptionImport
{
    private const string KEY_PATTERN = '/^[a-z0-9][a-z0-9_-]{0,63}$/D';

    private const string COLOUR_PATTERN = '/^#[0-9a-fA-F]{6}$/D';

    public function __construct(private SheetFile $file, private OptionWriter $options, private Locales $locales) {}

    /**
     * @return array{rows: array<int, array<string, string>>, new: int, changed: int, same: int, errors: list<array{line: int, code: string}>}
     */
    public function read(OptionGroup $group, string $path, string $extension): array
    {
        $default = $this->locales->default()->code;
        $sheet = $this->file->read($path, $extension, ['value_key', 'name_'.$default]);
        $result = ['rows' => $sheet['rows'], 'new' => 0, 'changed' => 0, 'same' => 0, 'errors' => $sheet['error'] === null ? [] : [['line' => 1, 'code' => $sheet['error']]]];
        $taken = array_flip(array_map(strval(...), DB::table('options')->where('option_group_id', $group->id)->pluck('value_key')->all()));

        foreach ($sheet['rows'] as $line => $row) {
            $problem = match (true) {
                preg_match(self::KEY_PATTERN, $row['value_key']) !== 1 => 'value_key',
                isset($taken[$row['value_key']]) => 'value_taken',
                trim($row['name_'.$default]) === '' => 'name',
                ($row['colour_hex'] ?? '') !== '' && preg_match(self::COLOUR_PATTERN, $row['colour_hex']) !== 1 => 'colour',
                ($row['light_transmission_key'] ?? '') !== '' && LightTransmission::tryFrom($row['light_transmission_key']) === null => 'transmission',
                default => null,
            };

            if ($problem !== null) {
                $result['errors'][] = ['line' => $line, 'code' => $problem];

                continue;
            }

            $taken[$row['value_key']] = true;
            $result['new']++;
        }

        return $result;
    }

    /**
     * @return array{written: int, errors: list<array{line: int, code: string}>}
     */
    public function apply(OptionGroup $group, string $path, string $extension): array
    {
        return DB::transaction(function () use ($group, $path, $extension): array {
            $read = $this->read($group, $path, $extension);

            if ($read['errors'] !== []) {
                return ['written' => 0, 'errors' => $read['errors']];
            }

            $order = (int) DB::table('options')->where('option_group_id', $group->id)->max('sort_order');

            foreach ($read['rows'] as $row) {
                $translations = [];

                foreach ($this->locales->codes() as $code) {
                    if (trim($row['name_'.$code] ?? '') !== '') {
                        $translations[$code] = ['name' => trim($row['name_'.$code])];
                    }
                }

                $this->options->create($group, ['value_key' => $row['value_key'], 'price_adjustment_kind' => 'none', 'colour_hex' => ($row['colour_hex'] ?? '') ?: null, 'light_transmission_key' => ($row['light_transmission_key'] ?? '') ?: null, 'sort_order' => ++$order, 'is_active' => false], $translations);
            }

            return ['written' => count($read['rows']), 'errors' => []];
        });
    }

    /**
     * A copy of one value under a free code, switched off until it is looked at.
     */
    public function duplicate(OptionGroup $group, Option $source): Option
    {
        $number = 2;

        while (DB::table('options')->where('option_group_id', $group->id)->where('value_key', $source->value_key.'-'.$number)->exists()) {
            $number++;
        }

        $data = array_intersect_key($source->getAttributes(), array_flip(['price_adjustment_kind', 'price_adjustment_minor', 'price_adjustment_bp', 'light_transmission_key', 'colour_hex']));

        return $this->options->create($group, $data + ['value_key' => $source->value_key.'-'.$number, 'sort_order' => (int) DB::table('options')->where('option_group_id', $group->id)->max('sort_order') + 1, 'is_active' => false], $this->options->translationsOf($source));
    }
}

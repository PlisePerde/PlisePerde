<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\LightTransmission;

/**
 * The fabric finder block of the home page (spec 094): a visitor picks a need and the block shows the categories that answer it.
 * This class holds the limits and the one stored form; what a category is called, where it leads and its picture are read from the
 * category when the block is drawn (FabricFinderPicks), never copied here (ADR-0802).
 */
final class HomeFabricFinder
{
    public const string TYPE = 'fabric_finder';

    /** A finder with fewer usable needs is not worth a choice. */
    public const int MIN_NEEDS = 2;

    public const int MAX_NEEDS = 8;

    public const int MAX_PICKS = 2;

    public const int MAX_FACTS = 3;

    public const int MAX_TITLE = 120;

    public const int MAX_INTRO = 200;

    public const int MAX_NEED_TITLE = 80;

    public const int MAX_NEED_TEXT = 120;

    public const int MAX_REASON = 240;

    public const int MAX_FACT_LABEL = 30;

    public const int MAX_FACT_VALUE = 40;

    /** Heroicon names a need may show. */
    public const array ICONS = ['sun', 'moon', 'eye', 'eye-slash', 'cloud', 'fire', 'light-bulb', 'home', 'swatch', 'sparkles'];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null null when no need has a title and a category
     */
    public static function normalise(array $data): ?array
    {
        $needs = [];
        $popularTaken = false;

        foreach (array_values((array) ($data['needs'] ?? [])) as $row) {
            $need = is_array($row) ? self::need($row, $popularTaken) : null;

            if ($need !== null && count($needs) < self::MAX_NEEDS) {
                $popularTaken = $popularTaken || isset($need['popular']);
                $needs[] = $need;
            }
        }

        if ($needs === []) {
            return null;
        }

        $block = ['type' => self::TYPE];

        foreach (['title' => self::MAX_TITLE, 'intro' => self::MAX_INTRO] as $key => $max) {
            $text = self::plain($data[$key] ?? null, $max);

            if ($text !== '') {
                $block[$key] = $text;
            }
        }

        $sample = LinkTarget::normalise(is_string($data['sample_url'] ?? null) ? trim($data['sample_url']) : '');

        if (LinkTarget::isValid($sample)) {
            $block['sample_url'] = $sample;
        }

        return $block + ['needs' => $needs];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private static function need(array $row, bool $popularTaken): ?array
    {
        $title = self::plain($row['title'] ?? null, self::MAX_NEED_TITLE);
        $picks = [];

        foreach (array_values((array) ($row['picks'] ?? [])) as $pick) {
            $clean = is_array($pick) ? self::pick($pick) : null;

            if ($clean !== null && count($picks) < self::MAX_PICKS) {
                $picks[] = $clean;
            }
        }

        if ($title === '' || $picks === []) {
            return null;
        }

        $need = ['icon' => in_array($row['icon'] ?? null, self::ICONS, true) ? (string) $row['icon'] : self::ICONS[0], 'title' => $title];
        $text = self::plain($row['text'] ?? null, self::MAX_NEED_TEXT);

        if ($text !== '') {
            $need['text'] = $text;
        }

        if (filter_var($row['popular'] ?? false, FILTER_VALIDATE_BOOLEAN) && ! $popularTaken) {
            $need['popular'] = true;
        }

        return $need + ['picks' => $picks];
    }

    /**
     * A pick needs a category and the reason it fits; its light class and facts are optional.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private static function pick(array $row): ?array
    {
        $category = HomeBlocks::publicId($row['category_id'] ?? null);
        $reason = self::plain($row['reason'] ?? null, self::MAX_REASON);

        if ($category === '' || $reason === '') {
            return null;
        }

        $pick = ['category_id' => $category];
        $light = LightTransmission::tryFrom(is_string($row['light'] ?? null) ? $row['light'] : '');

        if ($light !== null) {
            $pick['light'] = $light->value;
        }

        $pick['reason'] = $reason;
        $facts = [];

        foreach (array_values((array) ($row['facts'] ?? [])) as $fact) {
            $label = self::plain(is_array($fact) ? ($fact['label'] ?? null) : null, self::MAX_FACT_LABEL);
            $value = self::plain(is_array($fact) ? ($fact['value'] ?? null) : null, self::MAX_FACT_VALUE);

            if ($label !== '' && $value !== '' && count($facts) < self::MAX_FACTS) {
                $facts[] = ['label' => $label, 'value' => $value];
            }
        }

        return $facts === [] ? $pick : $pick + ['facts' => $facts];
    }

    private static function plain(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(trim(strip_tags($value)), 0, $max) : '';
    }
}

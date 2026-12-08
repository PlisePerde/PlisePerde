<?php

declare(strict_types=1);

namespace App\Services\Settings;

/**
 * Pairs of settings where the first may not exceed the second (CN-03); each is checked when the group of both is saved.
 */
final class SettingsPairRules
{
    private const array PAIRS = [
        'reviews' => [['body_min_chars', 'body_max_chars']],
        'search' => [['suggest_min_chars', 'max_query_length']],
    ];

    /** Moments written as `Y-m-d H:i`, which sort as text: the second has to be after the first. */
    private const array PERIODS = [
        'appearance' => [['announcement_starts_at', 'announcement_ends_at']],
    ];

    /**
     * @param  array<string, mixed>  $submitted
     * @return string|null why the group may not be stored like this
     */
    public static function refusal(string $group, array $submitted): ?string
    {
        foreach (self::PAIRS[$group] ?? [] as [$lower, $upper]) {
            $minimum = $submitted[$lower] ?? null;
            $maximum = $submitted[$upper] ?? null;

            if (is_numeric($minimum) && is_numeric($maximum) && (int) $minimum > (int) $maximum) {
                return (string) __('settings_rules.min_above_max', ['min' => __('settings_fields.'.$group.'.'.$lower), 'max' => __('settings_fields.'.$group.'.'.$upper)]);
            }
        }

        foreach (self::PERIODS[$group] ?? [] as [$from, $until]) {
            $start = $submitted[$from] ?? null;
            $end = $submitted[$until] ?? null;

            if (is_string($start) && $start !== '' && is_string($end) && $end !== '' && $end <= $start) {
                return (string) __('settings_rules.end_before_start', ['from' => __('settings_fields.'.$group.'.'.$from), 'until' => __('settings_fields.'.$group.'.'.$until)]);
            }
        }

        return null;
    }
}

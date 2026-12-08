<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Data\Pricing\OptionLine;
use App\Data\Pricing\ValidConfiguration;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Services\Localization\Locales;

/**
 * The chosen options of an order line, copied with their names in the order language (DOK-13): every document and legal
 * text reads this copy, so renaming an option later never changes what an old order says it contains.
 */
final readonly class LineOptions
{
    /** `order_items.variant_title_snapshot` length. */
    private const int TITLE_LENGTH = 255;

    public function __construct(private Locales $locales) {}

    /**
     * Every chosen value, priced or free, with the amount it added; the names are frozen in the order language.
     *
     * @param  list<OptionLine>  $priced
     * @return list<array{option_id: int, kind: string, amount_minor: int, group: string, name: string}>
     */
    public function snapshot(ValidConfiguration $configuration, array $priced, string $locale): array
    {
        $amounts = [];

        foreach ($priced as $line) {
            $amounts[$line->optionId] = $line->toArray();
        }

        $snapshot = [];

        foreach ($configuration->options as $option) {
            $amount = $amounts[$option->id] ?? ['option_id' => $option->id, 'kind' => $option->price_adjustment_kind->value, 'amount_minor' => 0];
            $snapshot[] = $amount + $this->names($option, $locale);
        }

        return $snapshot;
    }

    /**
     * The chosen fabric and colour of the variant as "Group: Value" in the order language, null for a variant without one.
     */
    public function variantTitle(ValidConfiguration $configuration, string $locale): ?string
    {
        $fabric = $configuration->variant->fabric_option_id === null ? null : Option::query()->find($configuration->variant->fabric_option_id);

        if (! $fabric instanceof Option) {
            return null;
        }

        $names = $this->names($fabric, $locale);

        return mb_substr($this->label($names['group'], $names['name']), 0, self::TITLE_LENGTH);
    }

    /**
     * "Group: Value" texts of a stored line, the fabric first. Rows written before the names were copied are skipped for
     * the options only, never invented from today's catalogue (DOK-13).
     *
     * @param  object  $item  an `order_items` row (or the same shape built before the order exists)
     * @return list<string>
     */
    public function labels(object $item): array
    {
        $labels = [];
        $variant = $item->variant_title_snapshot ?? null;

        if (is_string($variant) && $variant !== '') {
            $labels[] = $variant;
        }

        $options = $item->options_snapshot ?? null;
        $options = is_string($options) ? json_decode($options, true) : $options;

        foreach (is_array($options) ? $options : [] as $option) {
            if (isset($option['name']) && $option['name'] !== '') {
                $labels[] = $this->label((string) ($option['group'] ?? ''), (string) $option['name']);
            }
        }

        // The room staff typed (G-08) is the customer's own word for the place, so it is shown as it is.
        $room = $item->room_label ?? null;

        if (is_string($room) && $room !== '') {
            $labels[] = $room;
        }

        return array_values(array_unique($labels));
    }

    /**
     * The new option rows of a re-priced line, keeping the names already copied at sale time.
     *
     * @param  list<array<string, mixed>>  $repriced
     * @param  array<array-key, mixed>  $previous  the stored option rows (decoded JSON)
     * @return list<array<string, mixed>>
     */
    public function keepingNames(array $repriced, array $previous): array
    {
        $previous = array_values(array_filter($previous, is_array(...)));
        $byId = array_column($previous, null, 'option_id');
        $merged = [];

        foreach ($repriced as $row) {
            $merged[] = $row + array_intersect_key($byId[$row['option_id']] ?? [], ['group' => true, 'name' => true]);
        }

        // Free choices are not part of a re-pricing; they stay as sold.
        foreach ($previous as $row) {
            if (! in_array($row['option_id'] ?? null, array_column($repriced, 'option_id'), true)) {
                $merged[] = $row;
            }
        }

        return $merged;
    }

    private function label(string $group, string $name): string
    {
        return $group === '' ? $name : $group.': '.$name;
    }

    /**
     * @return array{group: string, name: string}
     */
    private function names(Option $option, string $locale): array
    {
        $fallback = $this->locales->default()->code;
        $group = $option->loadMissing(['group.translations', 'translations'])->group;

        return [
            'group' => $group instanceof OptionGroup ? (string) ($group->translated('name', $locale) ?? $group->translated('name', $fallback) ?? '') : '',
            'name' => (string) ($option->translated('name', $locale) ?? $option->translated('name', $fallback) ?? $option->value_key),
        ];
    }
}

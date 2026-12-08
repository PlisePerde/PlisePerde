<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Models\Option;
use App\Models\OrderItem;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * The choices of an order line as the workshop reads them ("Kumaş: Beyaz · Mekanizma: Zincirli"), in the shop's main language:
 * the variant's fabric plus the options recorded on the line (roles-permissions.md, workshop order view). No price is read.
 */
final readonly class OrderLineChoices
{
    public function __construct(private Locales $locales) {}

    public function describe(OrderItem $item): string
    {
        return $this->describeChoices(array_column((array) $item->options_snapshot, 'option_id'), $item->variant_id);
    }

    /**
     * The fabric of the variant and the chosen options, written as "group: option".
     *
     * @param  array<int|string, mixed>  $ids  option ids
     * @param  string|null  $locale  the language of the names; the shop's main language when null
     */
    public function describeChoices(array $ids, ?int $variantId, ?string $locale = null): string
    {
        $fabricId = DB::table('product_variants')->where('id', $variantId)->value('fabric_option_id');

        if (is_numeric($fabricId)) {
            array_unshift($ids, (int) $fabricId);
        }

        $locale ??= $this->locales->default()->code;
        $options = Option::query()->with(['translations', 'group.translations'])->whereIn('id', $ids)->get()->sortBy(static fn (Option $option): int => (int) array_search($option->id, $ids, false));

        return $options->map(static fn (Option $option): string => ($option->group === null ? '' : ($option->group->translatedOrDefault('name', $locale) ?? $option->group->code_key).': ').($option->translatedOrDefault('name', $locale) ?? $option->value_key))
            ->unique()->implode(' · ');
    }
}

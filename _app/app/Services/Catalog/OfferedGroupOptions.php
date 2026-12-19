<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Option;
use Illuminate\Support\Facades\DB;

/**
 * The active values of one option group that at least one of the given products offers, in the group's order, with their names
 * in the language: the profile colours and the mounting types of the features page's sheet and the colours page's chart.
 */
final readonly class OfferedGroupOptions
{
    /**
     * @param  list<int>  $productIds
     * @return list<array{key: string, name: string, hex: string|null}>
     */
    public function of(array $productIds, string $group, string $locale): array
    {
        return array_values(Option::query()
            ->with('translations')
            ->where('is_active', true)
            ->whereHas('group', static fn ($query) => $query->where('code_key', $group))
            ->whereIn('id', DB::table('product_options')->whereIn('product_id', $productIds)->where('is_active', true)->select('option_id'))
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (Option $option): array => ['key' => (string) $option->value_key, 'name' => (string) ($option->translatedOrDefault('name', $locale) ?? $option->value_key), 'hex' => $option->colour_hex === null ? null : (string) $option->colour_hex])
            ->all());
    }
}

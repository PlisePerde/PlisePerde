<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class SearchSettings extends Settings
{
    public int $suggest_min_chars;

    public int $suggest_debounce_ms;

    /** @phpstan-var array<int|string, mixed> */
    public array $suggest_limit_per_group;

    public int $recent_max_items;

    public int $typo_trigger_max_results;

    /** @phpstan-var array<int|string, mixed> */
    public array $typo_max_distance;

    public int $popular_cache_seconds;

    public int $max_query_length;

    /** @phpstan-var array<int|string, mixed> which texts are searched beside products (SearchCorpus::TYPES) */
    public array $content_types;

    /** @phpstan-var array<int|string, mixed> language code => terms always offered first */
    public array $popular_pinned;

    /** @phpstan-var array<int|string, mixed> language code => terms never offered */
    public array $popular_hidden;

    public int $idle_product_count;

    public int $idle_category_count;

    public static function group(): string
    {
        return 'search';
    }
}

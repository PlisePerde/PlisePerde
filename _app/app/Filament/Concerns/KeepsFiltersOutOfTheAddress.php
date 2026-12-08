<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

/**
 * For a list whose filters are keyed by record ids: redeclaring the property drops Filament's `#[Url]`, so those ids never reach
 * the address bar (URL-11, url-rules.md §13 "ekran durumu parametreleri").
 */
trait KeepsFiltersOutOfTheAddress
{
    /**
     * @var array<string, mixed>|null
     */
    public ?array $tableFilters = null;
}

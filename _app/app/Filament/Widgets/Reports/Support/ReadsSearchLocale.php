<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use App\Services\Localization\Locales;

/**
 * The language of a search chart. It comes from the page state, which can be tampered with, so only an active language is queried.
 */
trait ReadsSearchLocale
{
    protected function searchLocale(): ?string
    {
        $locales = app(Locales::class);
        $locale = $this->pageFilters['locale'] ?? $locales->default()->code;

        return is_string($locale) && $locales->isActive($locale) ? $locale : null;
    }

    protected function extraVariant(): string
    {
        return (string) $this->searchLocale();
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use App\Filament\Support\SeoFindingRows;
use App\Services\Localization\Locales;
use App\Services\Seo\SeoFindingAcknowledgements;
use Livewire\Attributes\On;

/**
 * The SEO findings of the language the page filter names, audited once per request for all the SEO widgets together. A
 * language that is not active (a tampered filter) shows every language, as an empty filter does.
 */
trait ReadsSeoFindings
{
    /**
     * @return list<array{key: string, problem: string, locale: string, type: string, name: string, url: string}>
     */
    protected function findings(): array
    {
        $locale = $this->pageFilters['locale'] ?? null;
        $locale = is_string($locale) && app(Locales::class)->isActive($locale) ? $locale : null;

        return $this->memo('seo|'.($locale ?? ''), static fn (): array => app(SeoFindingRows::class)->rows($locale));
    }

    /**
     * The same findings, each with the reason it was marked as intended or null while it is open. Read again on every call,
     * so a mark made in this request shows at once.
     *
     * @return list<array{key: string, problem: string, locale: string, type: string, name: string, url: string, reason: string|null}>
     */
    protected function markedFindings(): array
    {
        $reasons = app(SeoFindingAcknowledgements::class)->reasons();

        return array_map(static fn (array $row): array => $row + ['reason' => $reasons[$row['key']] ?? null], $this->findings());
    }

    /**
     * @return list<array{key: string, problem: string, locale: string, type: string, name: string, url: string, reason: string|null}>
     */
    protected function openFindings(): array
    {
        return array_values(array_filter($this->markedFindings(), static fn (array $row): bool => $row['reason'] === null));
    }

    /**
     * Another widget of the page marked or opened a finding.
     */
    #[On('seo-findings-changed')]
    public function refreshFindings(): void {}
}

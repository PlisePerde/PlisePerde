<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Search\SearchLog;
use App\Services\Search\SearchResultsPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Search results page (/arama/?q=). noindex: result pages are not content (SEO). Every completed search is logged once per
 * visitor and day with everything the typed words found, products and other content (ARA-51).
 */
final readonly class SearchController
{
    public function __invoke(Request $request, SearchResultsPage $page, SearchLog $log): View
    {
        $locale = app()->getLocale();
        $parameters = $this->scrubbed($request->query());
        $raw = $parameters['q'] ?? '';
        $query = is_string($raw) ? trim($raw) : '';
        $data = $page->for($query, $parameters, $locale);

        if ($query !== '' && ! $data['tooShort']) {
            $log->record($query, $locale, (int) $data['found'], $request->session()->getId());
        }

        return view('store.search', $data);
    }

    /**
     * Bytes that are not valid UTF-8 (bots, broken extensions) are replaced before any component serialises them to JSON,
     * which would otherwise fail with a 500.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function scrubbed(array $values): array
    {
        return array_map(
            fn (mixed $value): mixed => match (true) {
                is_array($value) => $this->scrubbed($value),
                is_string($value) => mb_scrub($value, 'UTF-8'),
                default => $value,
            },
            $values,
        );
    }
}

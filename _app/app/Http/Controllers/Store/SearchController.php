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
        $raw = $request->query('q', '');
        $query = is_string($raw) ? trim($raw) : '';
        $data = $page->for($query, $request->query(), $locale);

        if ($query !== '' && ! $data['tooShort']) {
            $log->record($query, $locale, (int) $data['found'], $request->session()->getId());
        }

        return view('store.search', $data);
    }
}

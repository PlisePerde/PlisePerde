<?php

declare(strict_types=1);

namespace App\Filament\Navigation;

use App\Services\Localization\TurkishText;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\DefaultGlobalSearchProvider;

/**
 * The sidebar search: Filament's record search, with the matching menu links listed first. The links are the ones this
 * person may open; every typed word must occur in the link name or its place, compared the Turkish way.
 */
final class MenuSearchProvider extends DefaultGlobalSearchProvider
{
    public function __construct(private readonly AdminNavigation $navigation, private readonly TurkishText $text) {}

    #[\Override]
    public function getResults(string $query): GlobalSearchResults
    {
        $results = GlobalSearchResults::make();
        $links = $this->matchingLinks($query);

        if ($links !== []) {
            $results->category((string) __('admin.menu.search_category'), $links);
        }

        foreach (parent::getResults($query)?->getCategories() ?? [] as $name => $records) {
            $results->category((string) $name, $records);
        }

        return $results;
    }

    /**
     * @return list<GlobalSearchResult>
     */
    private function matchingLinks(string $query): array
    {
        $words = array_values(array_filter(explode(' ', $this->text->fold(trim($query)))));

        if ($words === []) {
            return [];
        }

        $found = [];

        foreach ($this->navigation->searchableLinks() as $link) {
            $haystack = $this->text->fold($link['title'].' '.$link['place']);

            if (array_all($words, static fn (string $word): bool => str_contains($haystack, $word))) {
                $details = $link['place'] === '' ? [] : [(string) __('admin.menu.search_place') => $link['place']];
                // A match in the name itself comes before a match in the place only.
                $found[str_contains($this->text->fold($link['title']), $words[0]) ? 0 : 1][] = new GlobalSearchResult($link['title'], $link['url'], $details);
            }
        }

        ksort($found);
        $perAddress = [];

        // A shared link and its first tab are the same page: it is listed once, under the better of the two names.
        foreach (array_merge(...$found ?: [[]]) as $result) {
            $perAddress[$result->url] ??= $result;
        }

        return array_slice(array_values($perAddress), 0, config()->integer('panel_limits.menu.search_results'));
    }
}

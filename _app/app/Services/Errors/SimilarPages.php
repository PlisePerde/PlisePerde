<?php

declare(strict_types=1);

namespace App\Services\Errors;

use App\Services\Search\SearchSuggestions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pages that resemble a missing address: the words of its last segment go through the live search, so a mistyped product or
 * category address still leads somewhere useful. It must never fail an error page, so any problem yields an empty list.
 */
final readonly class SimilarPages
{
    private const int LIMIT = 4;

    public function __construct(private SearchSuggestions $suggestions) {}

    /**
     * @return list<array{name: string, url: string}>
     */
    public function for(Request $request, string $locale): array
    {
        $words = trim((string) Str::of($request->path())->afterLast('/')->replaceMatches('/[^\p{L}\p{N}]+/u', ' '));

        if ($words === '') {
            return [];
        }

        try {
            $groups = $this->suggestions->for($words, $locale);
        } catch (Throwable) {
            return [];
        }

        $current = '/'.trim($request->path(), '/').'/';
        $items = [];

        foreach ($groups as $group) {
            foreach ($group as $item) {
                if ($item['url'] !== $current) {
                    $items[$item['url']] = $item;
                }
            }
        }

        return array_slice(array_values($items), 0, self::LIMIT);
    }
}

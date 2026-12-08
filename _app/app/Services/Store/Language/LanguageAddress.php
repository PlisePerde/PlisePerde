<?php

declare(strict_types=1);

namespace App\Services\Store\Language;

use Illuminate\Http\Request;

/**
 * Site-relative addresses of a language or currency switch: the page's own query travels along, tracking parameters never do, so a
 * cached page cannot hand one visitor's campaign tags to the next (config `page_cache.ignored_query`).
 */
final class LanguageAddress
{
    public static function current(Request $request): string
    {
        return self::build($request->getPathInfo(), self::query($request));
    }

    /**
     * @return array<array-key, mixed>
     */
    public static function query(Request $request): array
    {
        return array_diff_key($request->query(), array_flip(array_map(strval(...), config()->array('page_cache.ignored_query'))));
    }

    /**
     * @param  array<array-key, mixed>  $query
     */
    public static function build(string $path, array $query): string
    {
        $string = http_build_query($query);

        return $path.($string === '' ? '' : '?'.$string);
    }

    /**
     * The same values under other parameter names; a name without an entry stays.
     *
     * @param  array<array-key, mixed>  $query
     * @param  array<string, string>  $names  current name => new name
     * @return array<array-key, mixed>
     */
    public static function rename(array $query, array $names): array
    {
        $renamed = [];

        foreach ($query as $name => $value) {
            $renamed[$names[$name] ?? $name] = $value;
        }

        return $renamed;
    }
}

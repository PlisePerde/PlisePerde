<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Services\Cache\RequestMemo;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * The full path of every category in the default language ("Plise › Beyaz"), read once per request: the tree is typed in by
 * staff and stays small.
 */
final readonly class CategoryPaths
{
    private const string SEPARATOR = ' › ';

    public function __construct(private Locales $locales, private RequestMemo $memo) {}

    public function of(int $categoryId): string
    {
        return $this->all()[$categoryId] ?? '#'.$categoryId;
    }

    /**
     * @return array<int, string>
     */
    public function all(): array
    {
        return $this->memo->remember('category-paths', function (): array {
            $locale = $this->locales->default()->code;
            $rows = DB::table('categories as c')->leftJoin('category_translations as t', static fn ($join) => $join->on('t.category_id', '=', 'c.id')->where('t.locale', $locale))
                ->get(['c.id', 'c.parent_id', 't.name'])->keyBy('id');
            $paths = [];

            foreach ($rows as $id => $row) {
                $names = [];
                $seen = [];

                for ($node = $row; $node !== null && ! isset($seen[$node->id]); $node = $node->parent_id === null ? null : $rows->get($node->parent_id)) {
                    $seen[$node->id] = true;
                    array_unshift($names, (string) ($node->name ?? '#'.$node->id));
                }

                $paths[(int) $id] = implode(self::SEPARATOR, $names);
            }

            return $paths;
        });
    }
}

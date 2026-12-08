<?php

declare(strict_types=1);

namespace App\Services\Routing;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Pagination of a page of this site: Laravel trims the trailing slash from the path, which would make every pagination link
 * differ from the canonical address of the page it opens (YON-06, YON-11).
 *
 * @template TKey of array-key
 * @template TValue
 *
 * @extends LengthAwarePaginator<TKey, TValue>
 */
final class PagePaginator extends LengthAwarePaginator
{
    public function path(): string
    {
        return rtrim((string) parent::path(), '/').'/';
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Audit\AuditLogger;
use App\Services\Cache\CacheVersions;
use Illuminate\Support\Facades\DB;

/**
 * Empties the search records (the analytics page and the popular searches of the storefront search box both read them). The
 * storefront's cached popular lists are dropped with them; a term the panel pinned stays, it is a setting and not a record.
 */
final readonly class SearchLogReset
{
    public function __construct(private CacheVersions $versions, private AuditLogger $audit) {}

    /**
     * @return int how many records were deleted
     */
    public function reset(): int
    {
        $deleted = DB::transaction(static fn (): int => DB::table('search_queries')->delete());

        $this->versions->bump(CacheVersions::SEARCH_POPULAR);
        $this->audit->record('search', 'search_log_reset', 'Search records reset', ['deleted' => $deleted]);

        return $deleted;
    }
}

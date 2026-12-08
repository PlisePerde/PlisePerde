<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Search\SearchLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('search:prune-queries {--duplicates : Only remove the extra rows of a search one session stored twice}')]
#[Description('Delete search_queries rows older than search.query_retention_months (docs/04-database/data-retention.md)')]
final class SearchPruneQueries extends Command
{
    public function handle(SearchLog $log): int
    {
        if ((bool) $this->option('duplicates')) {
            $this->components->info($log->removeDuplicates().' duplicate search queries deleted.');

            return self::SUCCESS;
        }

        $months = config('search.query_retention_months');

        if (! is_int($months) || $months < 1) {
            $this->components->info('No retention period is set; nothing deleted.');

            return self::SUCCESS;
        }

        $this->components->info($log->prune($months).' search queries deleted.');

        return self::SUCCESS;
    }
}

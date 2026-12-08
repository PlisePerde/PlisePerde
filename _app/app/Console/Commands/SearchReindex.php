<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Search\SearchReindexer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * ARA-11: rebuilds the folded search columns, safe to run again and again. v1 has no search_index table (ADR-0146): the
 * "index" is product_translations.name_folded plus the folded synonym terms.
 */
#[Signature('search:reindex {--locale= : Only this language} {--type= : product or synonym; both when left out}')]
#[Description('Rebuild the folded product names and synonym terms the search reads (ARA-11)')]
final class SearchReindex extends Command
{
    public function handle(SearchReindexer $reindexer): int
    {
        $type = $this->option('type');
        $locale = $this->option('locale');

        if ($type !== null && ! in_array($type, SearchReindexer::TYPES, true)) {
            $this->components->error('Unknown type; use one of: '.implode(', ', SearchReindexer::TYPES));

            return self::FAILURE;
        }

        foreach ($type === null ? SearchReindexer::TYPES : [$type] as $one) {
            $changed = $reindexer->run((string) $one, is_string($locale) && $locale !== '' ? $locale : null);
            $this->components->info($one.': '.$changed.' row(s) rewritten.');
        }

        return self::SUCCESS;
    }
}

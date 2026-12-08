<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Content\RelatedLinks\RelatedLinkAuditor;
use Illuminate\Console\Command;

/**
 * Reports broken or stale related links and pages without links (ADR-0789); with `--base` every link address is also requested.
 */
final class RelatedLinksAudit extends Command
{
    protected $signature = 'related-links:audit {--base= : Also request every link address on this site address}';

    protected $description = 'Report broken, redirecting or stale related links and pages without links';

    public function handle(RelatedLinkAuditor $auditor): int
    {
        $base = $this->option('base');
        $report = $auditor->run(is_string($base) ? $base : null);

        $this->info($report['checked'].' related links checked, '.$report['addresses'].' distinct addresses, '.count($report['empty']).' pages without a link (automatic mode).');

        foreach ($report['empty'] as $line) {
            $this->line('  no link: '.$line);
        }

        foreach ($report['stale'] as $line) {
            $this->warn('  stale: '.$line.' is not a live page (never shown; removed by the next refresh)');
        }

        foreach ($report['broken'] as $line) {
            $this->error('  BROKEN: '.$line);
        }

        return $report['broken'] === [] ? self::SUCCESS : self::FAILURE;
    }
}

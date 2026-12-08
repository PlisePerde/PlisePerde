<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\BrandDataRewriter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:brand-rewrite {old : Old brand name} {new : New brand name} {--old-domain= : Old mail domain (sender and security contact)} {--new-domain= : New mail domain} {--apply : Write the changes (default is report only)}')]
#[Description('Report (default) or rewrite stored data that still spells the old brand: product brand, typed SEO titles, sender name and addresses')]
final class OpsBrandRewrite extends Command
{
    public function handle(BrandDataRewriter $rewriter): int
    {
        $oldDomain = $this->stringOption('old-domain');
        $newDomain = $this->stringOption('new-domain');

        if (($oldDomain === null) !== ($newDomain === null)) {
            $this->components->error('Give --old-domain and --new-domain together.');

            return self::FAILURE;
        }

        $changes = $rewriter->plan((string) $this->argument('old'), (string) $this->argument('new'), $oldDomain, $newDomain);

        foreach ($changes as $change) {
            $this->line($change->target.': "'.$change->from.'" -> "'.$change->to.'"');
        }

        if ($changes === []) {
            $this->components->info('No stored data spells the old brand.');

            return self::SUCCESS;
        }

        if (! $this->option('apply')) {
            $this->components->warn(count($changes).' value(s) would change. Report only; re-run with --apply to write.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Write '.count($changes).' change(s) to the database?', false)) {
            $this->components->warn('Nothing written.');

            return self::FAILURE;
        }

        $this->components->info($rewriter->apply($changes).' value(s) rewritten.');

        return self::SUCCESS;
    }

    private function stringOption(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}

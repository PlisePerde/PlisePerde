<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\BrandTraceScanner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:brand-scan {terms* : Old brand names and domains to look for} {--root=* : Directories to scan, relative to the project} {--allow=* : Path prefixes where brand values may live}')]
#[Description('Scan source and stored content (product brand, SEO titles) for traces of an old brand or domain before a brand migration (must find 0)')]
final class OpsBrandScan extends Command
{
    private const array DEFAULT_ROOTS = ['app', 'config', 'resources', 'routes'];

    private const array DEFAULT_ALLOWED = ['app/Settings/'];

    private const array EXTENSIONS = ['.php', '.blade.php', '.js', '.css', '.json'];

    public function handle(BrandTraceScanner $scanner): int
    {
        /** @var list<string> $roots */
        $roots = (array) $this->option('root');
        /** @var list<string> $allowed */
        $allowed = (array) $this->option('allow');
        /** @var list<string> $terms */
        $terms = (array) $this->argument('terms');

        $matches = $scanner->scan(base_path(), $terms, $roots === [] ? self::DEFAULT_ROOTS : $roots, self::EXTENSIONS, $allowed === [] ? self::DEFAULT_ALLOWED : $allowed);

        $matches = [...$matches, ...$scanner->scanDatabase($terms)];

        foreach ($matches as $match) {
            $this->line($match);
        }

        if ($matches !== []) {
            $this->components->error(count($matches).' trace(s) of the old brand found; move them into settings first (BRM-02).');

            return self::FAILURE;
        }

        $this->components->info('No traces of the old brand found.');

        return self::SUCCESS;
    }
}

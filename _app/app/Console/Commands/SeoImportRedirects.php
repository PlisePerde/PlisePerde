<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Seo\LegacyRedirectImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('seo:import-redirects {file : CSV with old,new[,status] per line} {--dry-run : Check the file without writing anything}')]
#[Description('Load the 301 map of a previous site into the redirect table; rows that would hijack live content or point at nothing are skipped and listed')]
final class SeoImportRedirects extends Command
{
    public function handle(LegacyRedirectImporter $importer): int
    {
        $path = (string) $this->argument('file');
        $csv = is_file($path) ? file_get_contents($path) : false;

        if ($csv === false) {
            $this->components->error('The file cannot be read: '.$path);

            return self::FAILURE;
        }

        $result = $importer->import($csv, (bool) $this->option('dry-run'));

        foreach ($result['skipped'] as $skip) {
            $this->components->warn('Line '.$skip['line'].': '.$skip['reason']);
        }

        $this->components->info(($this->option('dry-run') ? 'Would import ' : 'Imported ').$result['imported'].' redirect(s); skipped '.count($result['skipped']).'.');

        return $result['skipped'] === [] ? self::SUCCESS : self::FAILURE;
    }
}

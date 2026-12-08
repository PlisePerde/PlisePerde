<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exceptions\Legal\LegalVersionException;
use App\Services\Legal\LegalDraftImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('legal:import-drafts {directory? : Folder with <document code>.<locale>.txt files}')]
#[Description('Import legal source texts as draft versions; nothing is approved or published')]
final class LegalImportDrafts extends Command
{
    public function handle(LegalDraftImporter $importer): int
    {
        $directory = (string) ($this->argument('directory') ?? base_path(config()->string('legal.draft_import_directory')));

        if (! is_dir($directory)) {
            $this->components->error("Folder not found: {$directory}");

            return self::FAILURE;
        }

        try {
            $result = $importer->import($directory);
        } catch (LegalVersionException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(count($result['created']).' drafts created, '.count($result['skipped']).' unchanged.');

        foreach ($result['missing'] as $label) {
            $this->components->warn("No legal document for {$label}.");
        }

        return $result['missing'] === [] ? self::SUCCESS : self::FAILURE;
    }
}

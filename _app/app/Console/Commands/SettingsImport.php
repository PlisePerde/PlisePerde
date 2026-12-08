<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Settings\SettingsImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;
use JsonException;

#[Signature('settings:import {file : Path of the exported JSON} {--dry-run : Only print the difference report} {--force : Apply without the confirmation question}')]
#[Description('Import settings from a JSON export after a difference report; all or nothing')]
final class SettingsImport extends Command
{
    public function handle(SettingsImporter $importer): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file)) {
            $this->components->error('File not found: '.$file);

            return self::FAILURE;
        }

        try {
            $payload = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($payload)) {
                throw new InvalidArgumentException('The file must contain a JSON object.');
            }

            $report = $importer->plan($payload);
        } catch (JsonException|InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($report->changes as $key => $change) {
            $this->line(sprintf('  %s: %s -> %s', $key, json_encode($change['old']), json_encode($change['new'])));
        }

        foreach ($report->ignored as $key) {
            $this->components->warn('Ignored: '.$key);
        }

        foreach ($report->secretsToFill as $key) {
            $this->components->warn('To be filled in the panel (secrets do not travel): '.$key);
        }

        foreach ($report->missingFiles as $key => $path) {
            $this->components->warn('Missing file for '.$key.': '.$path.' (upload it in the panel)');
        }

        foreach ($report->invalid as $key => $reason) {
            $this->components->error($key.': '.$reason);
        }

        $this->components->info(count($report->changes).' change(s), '.count($report->ignored).' ignored, '.count($report->invalid).' invalid.');

        if (! $report->canApply()) {
            return self::FAILURE;
        }

        if ($this->option('dry-run') || $report->changes === []) {
            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->components->confirm('Apply these changes?')) {
            return self::SUCCESS;
        }

        if (! $this->option('force') && $report->criticalKeys() !== [] && ! $this->components->confirm('These keys change the address of the site or its panel: '.implode(', ', $report->criticalKeys()).'. Apply them too?')) {
            return self::SUCCESS;
        }

        $importer->apply($report);
        $this->components->info('Settings imported.');

        return self::SUCCESS;
    }
}

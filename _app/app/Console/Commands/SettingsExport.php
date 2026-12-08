<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Settings\SettingsExporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('settings:export {--group=* : Limit to these group codes} {--include-critical : Also export security.admin_path and general.site_url} {--output= : Write to this file instead of stdout}')]
#[Description('Export settings as JSON for brand migration (encrypted values are never exported)')]
final class SettingsExport extends Command
{
    public function handle(SettingsExporter $exporter): int
    {
        /** @var list<string> $groups */
        $groups = (array) $this->option('group');
        $json = json_encode(
            $exporter->export($groups, (bool) $this->option('include-critical')),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        $output = $this->option('output');

        if (is_string($output) && $output !== '') {
            if (@file_put_contents($output, $json.PHP_EOL) === false) {
                $this->components->error('Could not write the export to '.$output);

                return self::FAILURE;
            }

            $this->components->info('Settings exported to '.$output);

            return self::SUCCESS;
        }

        $this->line($json);

        return self::SUCCESS;
    }
}

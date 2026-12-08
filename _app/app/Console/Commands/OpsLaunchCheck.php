<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\LaunchReadiness;
use App\Services\Settings\UnsetSettingsFinder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:launch-check')]
#[Description('List what is still missing before the shop can take real orders')]
final class OpsLaunchCheck extends Command
{
    public function handle(LaunchReadiness $readiness, UnsetSettingsFinder $unset): int
    {
        $this->listEmptySettings($unset->find());
        $problems = $readiness->problems();

        if ($problems === []) {
            $this->components->info('Ready to launch.');

            return self::SUCCESS;
        }

        foreach ($problems as $problem) {
            $this->components->error($problem);
        }

        return self::FAILURE;
    }

    /**
     * Empty settings do not block the launch by themselves (their features stay off, settings-reference.md section 1.1),
     * but the list is shown so nothing is left empty by accident.
     *
     * @param  list<string>  $keys
     */
    private function listEmptySettings(array $keys): void
    {
        if ($keys !== []) {
            $this->components->warn(count($keys).' setting(s) are empty; their features stay off: '.implode(', ', $keys));
        }
    }
}

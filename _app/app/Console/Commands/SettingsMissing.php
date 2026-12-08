<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Settings\UnsetSettingsFinder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('settings:missing')]
#[Description('List settings that are still empty; features bound to them stay disabled')]
final class SettingsMissing extends Command
{
    public function handle(UnsetSettingsFinder $finder): int
    {
        $keys = $finder->find();

        foreach ($keys as $key) {
            $this->line($key);
        }

        $this->components->info(count($keys).' setting(s) are empty.');

        return self::SUCCESS;
    }
}

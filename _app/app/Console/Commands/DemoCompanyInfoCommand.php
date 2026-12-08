<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Legal\DemoCompanyInfo;
use Database\Seeders\Demo\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:company-info {action : "fill" puts visibly fake commercial details into the empty fields, "clear" removes them}')]
#[Description('Removable stand-in commercial details for a development machine; filling is refused on a live or staging shop')]
final class DemoCompanyInfoCommand extends Command
{
    public function handle(DemoCompanyInfo $info): int
    {
        $action = (string) $this->argument('action');

        if (! in_array($action, ['fill', 'clear'], true)) {
            $this->components->error('The action is "fill" or "clear".');

            return self::INVALID;
        }

        // Clearing stays allowed everywhere: it is how a stand-in value that reached a server is taken out.
        if ($action === 'fill' && app()->environment(DemoSeeder::GUARDED_ENVIRONMENTS)) {
            $this->components->error('Stand-in details are never written on a live or staging shop.');

            return self::FAILURE;
        }

        $count = $action === 'fill' ? $info->fill() : $info->clear();
        $this->components->info($count.' field(s) '.($action === 'fill' ? 'filled' : 'cleared').'.');

        return self::SUCCESS;
    }
}

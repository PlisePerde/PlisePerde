<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Errors\MaintenanceNotice;
use App\Services\Maintenance\StaffBypass;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\NullOutput;

#[Signature('ops:down {--render : Pre-render the maintenance page so it is served before the framework boots}')]
#[Description('Enter maintenance mode: visitors get 503 with Retry-After, signed-in staff keep working (leave with `up`)')]
final class OpsDown extends Command
{
    public function handle(StaffBypass $bypass, MaintenanceNotice $notice): int
    {
        $options = ['--secret' => $bypass->secret(), '--retry' => (string) $notice->retryAfterSeconds()];

        if ($this->option('render')) {
            $options['--render'] = config()->string('maintenance.prerender_view');
        }

        // The framework prints the bypass address, which holds the secret; it must not reach a terminal or a deploy log (DPL-15).
        $status = Artisan::call('down', $options, new NullOutput);

        if ($status !== self::SUCCESS || ! $this->laravel->maintenanceMode()->active()) {
            $this->components->error('Maintenance mode could not be enabled.');

            return self::FAILURE;
        }

        $this->components->info('Maintenance mode is on. Visitors see the maintenance page; signed-in staff keep working.');

        return self::SUCCESS;
    }
}

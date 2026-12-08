<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Backup\Restore\OutboundGuard;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\LaravelSettings\Settings;

#[Signature('ops:disable-outbound {--check : change nothing; fail when a switch is open (staging verification, ENV-05)}')]
#[Description('Close payment, messaging, shipping, e-invoice, IndexNow and Merchant outputs before a restore rehearsal (refused when APP_ENV=production)')]
final class OpsDisableOutbound extends Command
{
    public function handle(OutboundGuard $guard): int
    {
        if ($this->option('check') === true) {
            return $this->check($guard);
        }

        if (app()->isProduction()) {
            $this->components->error('Refusing to run in production: this command switches live services off.');

            return self::FAILURE;
        }

        /** @var array<class-string<Settings>, array<string, mixed>> $switches */
        $switches = config('ops.outbound');

        foreach ($switches as $class => $properties) {
            $settings = app($class);

            foreach ($properties as $property => $closedValue) {
                $settings->{$property} = $closedValue;
                $this->line(class_basename($class).'.'.$property.' = '.json_encode($closedValue));
            }

            $settings->save();
        }

        $this->components->info('Outbound services are closed.');

        return self::SUCCESS;
    }

    private function check(OutboundGuard $guard): int
    {
        $open = $guard->openSwitches();

        if ($open === []) {
            $this->components->info('Outbound services are closed.');

            return self::SUCCESS;
        }

        $this->components->error('Outbound switches are open: '.implode(', ', $open).'.');

        return self::FAILURE;
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Automations\AbandonedCartRunner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('automations:abandoned-carts')]
#[Description('Send the due steps of the abandoned-checkout series to recipients the consent gate allows (OTM-30…35)')]
final class AutomationsAbandonedCarts extends Command
{
    public function handle(AbandonedCartRunner $runner): int
    {
        $this->components->info('Sent '.$runner->run().' reminder(s).');

        return self::SUCCESS;
    }
}

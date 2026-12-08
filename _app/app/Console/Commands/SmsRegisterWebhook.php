<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Messaging\NetgsmReportWebhook;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sms:register-webhook')]
#[Description('Register the delivery report address with Netgsm and store a fresh shared secret')]
final class SmsRegisterWebhook extends Command
{
    public function handle(NetgsmReportWebhook $webhook): int
    {
        if (! $webhook->register()) {
            $this->components->error('Netgsm did not accept the delivery report address '.$webhook->url().': '.($webhook->failure() ?? 'unknown reason').'.');

            return self::FAILURE;
        }

        $this->components->info('Netgsm now sends delivery reports to '.$webhook->url().'.');

        return self::SUCCESS;
    }
}

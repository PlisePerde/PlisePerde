<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\WhatsAppProvider;
use App\Exceptions\Messaging\WhatsAppConfigurationException;
use App\Services\Messaging\WhatsAppProviders;
use App\Services\Messaging\WhatsAppTemplateApprovals;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;

#[Signature('whatsapp:sync-templates')]
#[Description('Take over the approval state of every WhatsApp template from Meta (BLD-09)')]
final class WhatsAppSyncTemplates extends Command
{
    public function handle(WhatsAppProviders $providers, WhatsAppTemplateApprovals $approvals): int
    {
        if (! $providers->active() instanceof WhatsAppProvider) {
            $this->components->info('The WhatsApp channel is switched off; nothing to sync.');

            return self::SUCCESS;
        }

        try {
            $this->components->info("Synced {$approvals->sync()} WhatsApp template approvals.");
        } catch (WhatsAppConfigurationException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        } catch (RequestException $exception) {
            $this->components->error('Meta refused the template list: HTTP '.$exception->response->status().'.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

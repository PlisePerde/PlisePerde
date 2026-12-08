<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\EInvoiceProvider;
use App\Services\Invoicing\InvoiceProviders;
use App\Services\Invoicing\InvoiceSync;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('invoices:sync {--keep-alive : Also make one authenticated call so the integrator authorization does not lapse}')]
#[Description('Retry legal documents the outbox gave up on, fetch the integrator PDFs that were not ready and ask the integrator whether issued documents still stand')]
final class InvoicesSync extends Command
{
    public function handle(InvoiceSync $sync, InvoiceProviders $providers): int
    {
        $provider = $providers->current();

        if (! $provider instanceof EInvoiceProvider) {
            $this->components->info('No integrator is configured; documents are cut by hand.');

            return self::SUCCESS;
        }

        if ($this->option('keep-alive') === true) {
            $check = $provider->checkConnection();
            $check->ok ? $this->components->info($check->message) : $this->components->warn($check->message);
        }

        $this->components->info('Issued: '.$sync->retryUnissued().', files stored: '.$sync->fetchMissingFiles().'.');
        $this->components->info('Statuses asked: '.$sync->checkStatuses().'.');

        return self::SUCCESS;
    }
}

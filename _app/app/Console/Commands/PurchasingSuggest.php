<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Purchasing\SuggestionNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('purchasing:suggest')]
#[Description('Tell purchasing staff about low material once a day (SAT-22); never creates an order')]
final class PurchasingSuggest extends Command
{
    public function handle(SuggestionNotifier $notifier): int
    {
        $sent = $notifier->run();
        $this->components->info("Notified {$sent} user(s).");

        return self::SUCCESS;
    }
}

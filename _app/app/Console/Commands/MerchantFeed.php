<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Merchant\MerchantFeeds;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('merchant:feed {--force : Rebuild every producible feed now, whatever its age}')]
#[Description('Write the Google Merchant Center feed files that are due (GMC-17)')]
final class MerchantFeed extends Command
{
    public function handle(MerchantFeeds $feeds): int
    {
        $written = $feeds->refresh((bool) $this->option('force'));
        $this->components->info($written === [] ? 'No feed was due.' : 'Wrote feed(s): '.implode(', ', $written).'.');

        return self::SUCCESS;
    }
}

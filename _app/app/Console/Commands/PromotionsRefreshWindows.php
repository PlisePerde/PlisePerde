<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Promotions\PromotionWindowWatcher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('promotions:refresh-windows')]
#[Description('Reset the listing and page caches when a promotion has started or ended')]
final class PromotionsRefreshWindows extends Command
{
    public function handle(PromotionWindowWatcher $watcher): int
    {
        $this->components->info("Promotion windows crossed: {$watcher->refresh()}.");

        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Seo\IndexNow;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('seo:indexnow')]
#[Description('Send the queued changed URLs to IndexNow in one batch (SR-22, SR-23); only in production with the setting on')]
final class SeoIndexNow extends Command
{
    public function handle(IndexNow $indexNow): int
    {
        $this->components->info('Announced '.$indexNow->send().' URL(s).');

        return self::SUCCESS;
    }
}

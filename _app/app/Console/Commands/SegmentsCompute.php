<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Segments\SegmentComputer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('segments:compute')]
#[Description('Rebuild the member list of every active customer segment')]
final class SegmentsCompute extends Command
{
    public function handle(SegmentComputer $computer): int
    {
        $this->components->info("Recomputed {$computer->computeAll()} segments.");

        return self::SUCCESS;
    }
}

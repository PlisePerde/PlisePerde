<?php

declare(strict_types=1);

namespace App\Filament\Resources\Segments\Pages;

use App\Filament\Resources\Segments\SegmentResource;
use Filament\Resources\Pages\EditRecord;

final class EditSegment extends EditRecord
{
    #[\Override]
    protected static string $resource = SegmentResource::class;

    use QueuesComputation;

    protected function afterSave(): void
    {
        $this->queueComputation();
    }
}

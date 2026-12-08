<?php

declare(strict_types=1);

namespace App\Filament\Resources\QualityChecklistItems\Pages;

use App\Filament\Resources\QualityChecklistItems\PreviewChecklistAction;
use App\Filament\Resources\QualityChecklistItems\QualityChecklistItemResource;
use App\Services\Production\QualityChecklist;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

final class ManageQualityChecklistItems extends ManageRecords
{
    #[\Override]
    protected static string $resource = QualityChecklistItemResource::class;

    /**
     * Without a general item a product outside the listed categories passes quality with no check at all.
     */
    #[\Override]
    public function getSubheading(): ?string
    {
        return app(QualityChecklist::class)->hasGeneralItem() ? null : (string) __('order_ops.quality.no_general');
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make(), PreviewChecklistAction::make()];
    }
}

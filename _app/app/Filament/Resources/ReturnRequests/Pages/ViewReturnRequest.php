<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests\Pages;

use App\Filament\Concerns\ReloadsRecordAfterAction;
use App\Filament\Resources\ReturnRequests\Actions\ReturnFileActions;
use App\Filament\Resources\ReturnRequests\Actions\ReturnMoneyActions;
use App\Filament\Resources\ReturnRequests\Actions\ReturnReviewActions;
use App\Filament\Resources\ReturnRequests\ReturnEvidenceAction;
use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

final class ViewReturnRequest extends ViewRecord
{
    use ReloadsRecordAfterAction;

    #[\Override]
    protected static string $resource = ReturnRequestResource::class;

    protected function getHeaderActions(): array
    {
        $group = static fn (string $name, array $actions): ActionGroup => ActionGroup::make($actions)->label(__('order_ops.return_groups.'.$name))->button()->color('gray');

        return [
            $group('review', ReturnReviewActions::all()),
            $group('money', ReturnMoneyActions::all()),
            $group('files', [ReturnEvidenceAction::make(), ...ReturnFileActions::all()]),
        ];
    }
}

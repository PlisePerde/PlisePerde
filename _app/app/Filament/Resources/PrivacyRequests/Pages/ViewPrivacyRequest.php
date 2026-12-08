<?php

declare(strict_types=1);

namespace App\Filament\Resources\PrivacyRequests\Pages;

use App\Filament\Resources\PrivacyRequests\PrivacyRequestResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

final class ViewPrivacyRequest extends ViewRecord
{
    #[\Override]
    protected static string $resource = PrivacyRequestResource::class;

    protected function getHeaderActions(): array
    {
        // A step moves the record on, so the page reloads it and shows the next steps. The hook returns nothing: Filament
        // replaces an action's result (a download, say) with whatever `after()` returns.
        return array_map(fn (Action $action): Action => $action->after(function (): void {
            $this->getRecord()->refresh();
        }), PrivacyRequestResource::stepActions());
    }
}

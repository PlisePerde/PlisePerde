<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * A record page whose actions change the viewed record itself: the status badge, the infolist and the action visibility are
 * rebuilt from the database after every action instead of from the attributes loaded before it (TD-094, TD-186).
 */
trait ReloadsRecordAfterAction
{
    protected function afterActionCalled(Action $action): void
    {
        parent::afterActionCalled($action);

        $record = $this->record;

        if ($record instanceof Model && $record->exists) {
            $record->refresh();
        }
    }
}

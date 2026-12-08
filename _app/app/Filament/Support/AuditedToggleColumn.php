<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Filament\Tables\Columns\ToggleColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * An on/off column that edits one boolean of the row in place: only those who may update the record can flip it,
 * the server refuses anyone else and the change is written to the audit log like any other edit.
 */
final class AuditedToggleColumn
{
    public static function make(string $name, string $label, string $logName, string $event): ToggleColumn
    {
        return ToggleColumn::make($name)
            ->label($label)
            ->disabled(static fn (Model $record): bool => ! Auth::user()?->can('update', $record))
            ->updateStateUsing(static function (Model $record, bool $state) use ($name, $logName, $event): bool {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('update', $record), 403);

                $record->setAttribute($name, $state);
                $record->save();
                app(AuditLogger::class)->record($logName, $event, 'Toggled '.$name, [$name => $state], $record, $actor);

                return $state;
            });
    }
}

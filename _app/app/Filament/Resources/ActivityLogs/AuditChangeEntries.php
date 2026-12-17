<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Illuminate\Database\Eloquent\Model;
use Rmsramos\Activitylog\Helpers\ActivityChanges;
use Spatie\Activitylog\Models\Activity;

/**
 * The "changes" card of an audit entry as read-only key/value tables (ADR-0821). The plugin drew each value in a one-line input, so a
 * long value (a role's permission list) was cut off; here every value wraps and is read in full. The data and its source are the plugin's.
 */
final class AuditChangeEntries
{
    private const string EMPTY_VALUE = '—';

    private const string KEY_COLUMN_WIDTH = '12rem';

    /**
     * @return list<Component>
     */
    public static function for(?Model $record): array
    {
        if (! $record instanceof Activity || ! ActivityChanges::hasVisibleDetails($record)) {
            return [];
        }

        $changes = ActivityChanges::changes($record);
        $tables = [];

        if (($properties = ActivityChanges::customProperties($record)) !== []) {
            $tables[] = self::table('properties', $properties)->columnSpanFull();
        }

        foreach (['old', 'attributes'] as $part) {
            if (($values = $changes[$part]) !== null && $values !== []) {
                $tables[] = self::table($part, $values);
            }
        }

        return $tables;
    }

    /**
     * @param  array<array-key, mixed>  $values
     */
    private static function table(string $part, array $values): RepeatableEntry
    {
        $rows = [];

        foreach ($values as $key => $value) {
            $rows[] = ['key' => (string) $key, 'value' => self::text($value)];
        }

        return RepeatableEntry::make('audit_'.$part)
            ->label(__('activitylog::forms.fields.'.$part.'.label'))
            ->state($rows)
            ->table([
                // Filament's text clips instead of widening its cell, so the key column has a width of its own; a longer key wraps.
                TableColumn::make(__('settings_form.map_key'))->width(self::KEY_COLUMN_WIDTH),
                TableColumn::make(__('settings_form.map_value')),
            ])
            ->schema([
                TextEntry::make('key')->label(__('settings_form.map_key'))->extraAttributes(['class' => 'wrap-anywhere']),
                TextEntry::make('value')->label(__('settings_form.map_value'))->extraAttributes(['class' => 'wrap-anywhere']),
            ]);
    }

    /**
     * A list of plain values reads as one comma-separated line; anything nested keeps its JSON so nothing of the record is lost.
     */
    private static function text(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '' => self::EMPTY_VALUE,
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            is_array($value) && array_is_list($value) && array_all($value, static fn (mixed $item): bool => is_scalar($item)) => implode(', ', array_map(strval(...), $value)),
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}

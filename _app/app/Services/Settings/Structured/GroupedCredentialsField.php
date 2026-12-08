<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Services\Database\JsonDocument;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

/**
 * Encrypted credentials grouped by an owner code ({owner: {name: value}}), for the backup destinations and shipping carriers
 * whose key names depend on the provider. Each row names one stored value without showing it: a blank value keeps it, removing
 * the row deletes it.
 */
final class GroupedCredentialsField implements StructuredField
{
    private const int NAME_MAX_LENGTH = 60;

    private const int VALUE_MAX_LENGTH = 2000;

    public function component(string $key, string $label): Repeater
    {
        return Repeater::make($key)->label($label)->columnSpanFull()->columns(['default' => 1, 'lg' => 3])->defaultItems(0)->reorderable(false)->addActionLabel(__('settings_form.credentials.add'))->schema([
            TextInput::make('owner')->label(__('settings_form.credentials.owner'))->required()->maxLength(self::NAME_MAX_LENGTH),
            TextInput::make('name')->label(__('settings_form.credentials.name'))->required()->maxLength(self::NAME_MAX_LENGTH),
            TextInput::make('value')->label(__('settings_form.credentials.value'))->password()->revealable()->autocomplete('new-password')->maxLength(self::VALUE_MAX_LENGTH)->placeholder(__('settings_form.credentials.keep')),
        ]);
    }

    public function toState(array $value): array
    {
        $rows = [];

        foreach ($value as $owner => $entries) {
            foreach (is_array($entries) ? array_keys($entries) : [] as $name) {
                $rows[] = ['owner' => (string) $owner, 'name' => (string) $name, 'value' => null];
            }
        }

        return $rows;
    }

    public function fromState(array $state, array $stored): array
    {
        $result = [];

        foreach (array_filter($state, is_array(...)) as $row) {
            $owner = trim((string) ($row['owner'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            $typed = trim((string) ($row['value'] ?? ''));
            $kept = is_array($stored[$owner] ?? null) ? ($stored[$owner][$name] ?? null) : null;

            if ($owner !== '' && $name !== '' && ($typed !== '' || $kept !== null)) {
                $result[$owner][$name] = $typed !== '' ? $typed : $kept;
            }
        }

        // Anything stored in another shape (a value without an owner group) is not shown here and is never lost.
        $flat = array_filter($stored, static fn (mixed $entry): bool => ! is_array($entry));
        $result += $flat;

        return JsonDocument::same($result, $stored) ? $stored : $result;
    }
}

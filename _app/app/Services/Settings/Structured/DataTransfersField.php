<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Settings\GeneralSettings;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/**
 * `legal.data_transfers`: one record per integration that receives personal data (KVG-22, KVG-23).
 */
final readonly class DataTransfersField implements StructuredField
{
    public function __construct(private GeneralSettings $general) {}

    public function component(string $key, string $label): Repeater
    {
        $codes = array_map(strval(...), config()->array('legal.transfer_integrations'));

        return Repeater::make($key)->label($label)->columnSpanFull()->columns(2)->defaultItems(0)->addActionLabel(__('settings_form.transfers.add'))->schema([
            Select::make('integration')->label(__('settings_form.transfers.integration'))->required()->native(false)->disableOptionsWhenSelectedInSiblingRepeaterItems()
                ->options(array_combine($codes, array_map(static fn (string $code): string => (string) __('settings_form.transfers.integrations.'.$code), $codes))),
            TextInput::make('mechanism')->label(__('settings_form.transfers.mechanism'))->required()->maxLength(255),
            DatePicker::make('agreement_date')->label(__('settings_form.transfers.agreement_date'))->native(false)->required()->maxDate(now($this->general->timezone)->toDateString()),
            TextInput::make('notice_version')->label(__('settings_form.transfers.notice_version'))->integer()->required()->minValue(1),
        ]);
    }

    public function toState(array $value): array
    {
        return array_values($value);
    }

    public function fromState(array $state, array $stored): array
    {
        $records = [];

        foreach (array_filter($state, is_array(...)) as $row) {
            if (blank($row['integration'] ?? null)) {
                continue;
            }

            $records[] = [
                'integration' => (string) $row['integration'],
                'mechanism' => trim((string) ($row['mechanism'] ?? '')),
                'agreement_date' => substr((string) ($row['agreement_date'] ?? ''), 0, 10),
                'notice_version' => (int) ($row['notice_version'] ?? 0),
            ];
        }

        return $records;
    }
}

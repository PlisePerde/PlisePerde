<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Rules\ValidIban;
use App\Services\Localization\TurkishText;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\DB;

/**
 * `payments.bank_transfer_accounts`: list of {bank_name, account_holder, iban, currency_code}.
 */
final readonly class BankAccountsField implements StructuredField
{
    private const int TEXT_MAX_LENGTH = 120;

    public function component(string $key, string $label): Repeater
    {
        return Repeater::make($key)->label($label)->columnSpanFull()->addActionLabel(__('settings_form.bank.add'))
            ->table(array_map(static fn (string $field): TableColumn => TableColumn::make((string) __('settings_form.bank.'.$field)), ['bank_name', 'account_holder', 'iban', 'currency_code']))->compact()->schema([
                TextInput::make('bank_name')->label(__('settings_form.bank.bank_name'))->required()->maxLength(self::TEXT_MAX_LENGTH)->extraInputAttributes(['aria-label' => __('settings_form.bank.bank_name')]),
                TextInput::make('account_holder')->label(__('settings_form.bank.account_holder'))->required()->maxLength(self::TEXT_MAX_LENGTH)->extraInputAttributes(['aria-label' => __('settings_form.bank.account_holder')]),
                TextInput::make('iban')->label(__('settings_form.bank.iban'))->required()->maxLength(self::TEXT_MAX_LENGTH)->rule(new ValidIban)->distinct()->extraInputAttributes(['class' => 'tabular-nums', 'aria-label' => __('settings_form.bank.iban')]),
                Select::make('currency_code')->label(__('settings_form.bank.currency_code'))->required()->selectablePlaceholder(false)->extraInputAttributes(['aria-label' => __('settings_form.bank.currency_code')])
                    ->options(static fn (): array => DB::table('currencies')->orderBy('code')->pluck('code', 'code')->all()),
            ]);
    }

    public function toState(array $value): array
    {
        return array_values($value);
    }

    public function fromState(array $state, array $stored): array
    {
        return array_values(array_map(static fn (array $account): array => [
            'bank_name' => trim((string) ($account['bank_name'] ?? '')),
            'account_holder' => trim((string) ($account['account_holder'] ?? '')),
            'iban' => preg_replace('/\s+/', '', (string) ($account['iban'] ?? '')) ?? '',
            'currency_code' => app(TurkishText::class)->upper(trim((string) ($account['currency_code'] ?? '')), 'en'),
        ], array_filter($state, is_array(...))));
    }
}

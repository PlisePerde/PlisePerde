<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Returns\RefundAccounts;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The reason asked beside a `payee_name` field when the account holder is not the buyer of the order (IAD-30). The payee field
 * must be `live`; the server refuses such a holder without a reason whatever the form showed (PayeeVerification).
 */
final class PayeeOverrideField
{
    public static function make(int $orderId, string $payeeField = 'payee_name'): Textarea
    {
        $differs = static fn (Get $get): bool => trim((string) $get($payeeField)) !== '' && ! app(RefundAccounts::class)->matchesOrder($orderId, (string) $get($payeeField));

        return Textarea::make('payee_override_reason')
            ->label(__('consumer_rights_admin.payee_override_reason'))
            ->helperText(__('consumer_rights_admin.payee_override_help'))
            ->visible($differs)
            ->required($differs)
            ->maxLength(500);
    }
}

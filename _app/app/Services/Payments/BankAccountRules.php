<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Services\Returns\IbanValidator;
use Illuminate\Support\Facades\DB;

/**
 * The accounts customers are told to pay into (`payments.bank_transfer_accounts`): every IBAN passes the length and check
 * digit test, every currency is one the shop knows and no account is listed twice.
 */
final readonly class BankAccountRules
{
    public function __construct(private IbanValidator $iban) {}

    /**
     * @param  array<mixed>  $accounts
     * @return 'iban'|'currency'|'duplicate'|null what is wrong; null when the list may be stored
     */
    public function refusal(array $accounts): ?string
    {
        $currencies = DB::table('currencies')->pluck('code')->all();
        $seen = [];

        foreach ($accounts as $account) {
            $number = is_array($account) && is_string($account['iban'] ?? null) ? $this->iban->normalize($account['iban']) : '';

            if (! $this->iban->isValid($number)) {
                return 'iban';
            }

            if (! in_array($account['currency_code'] ?? null, $currencies, true)) {
                return 'currency';
            }

            if (isset($seen[$number])) {
                return 'duplicate';
            }

            $seen[$number] = true;
        }

        return null;
    }
}

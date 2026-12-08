<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\Currency;
use Illuminate\Database\Seeder;

/**
 * ISO 4217 reference rows (ADR-0015); safe to run repeatedly.
 */
final class CurrencySeeder extends Seeder
{
    /**
     * @var list<array{code: string, exponent: int, symbol: string, is_active: bool}>
     */
    private const array CURRENCIES = [
        ['code' => 'TRY', 'exponent' => 2, 'symbol' => '₺', 'is_active' => true],
        ['code' => 'EUR', 'exponent' => 2, 'symbol' => '€', 'is_active' => true],
        ['code' => 'USD', 'exponent' => 2, 'symbol' => '$', 'is_active' => false],
    ];

    public function run(): void
    {
        foreach (self::CURRENCIES as $currency) {
            Currency::query()->firstOrCreate(['code' => $currency['code']], $currency);
        }
    }
}

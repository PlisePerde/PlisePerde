<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\TaxClass;
use Illuminate\Database\Seeder;

/**
 * Tax class codes only; rates are never seeded (SED-08) and are decided with the accountant.
 */
final class TaxClassSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const array CLASSES = [
        'standard' => 'Standart',
        'reduced' => 'İndirimli',
        'service' => 'Hizmet',
        'exempt' => 'Muaf',
    ];

    public function run(): void
    {
        foreach (self::CLASSES as $code => $name) {
            TaxClass::query()->firstOrCreate(['code_key' => $code], ['name' => $name, 'is_active' => true]);
        }
    }
}

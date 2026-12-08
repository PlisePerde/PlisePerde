<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string $iso3
 * @property string $phone_country_code
 * @property bool $is_active
 * @property string $address_format_key
 * @property int $sort_order
 */
#[Fillable(['code', 'iso3', 'phone_country_code', 'is_active', 'address_format_key', 'sort_order'])]
final class Country extends Model
{
    #[\Override]
    protected $table = 'countries';

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}

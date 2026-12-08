<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property int $exponent
 * @property string $symbol
 * @property bool $is_active
 */
#[Fillable(['code', 'exponent', 'symbol', 'is_active'])]
final class Currency extends Model
{
    #[\Override]
    protected $table = 'currencies';

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}

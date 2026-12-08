<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $customer_group_id
 * @property string $locale
 * @property string $name
 */
#[Fillable(['customer_group_id', 'locale', 'name'])]
final class CustomerGroupTranslation extends Model
{
    #[\Override]
    protected $table = 'customer_group_translations';

    #[\Override]
    public $timestamps = false;
}

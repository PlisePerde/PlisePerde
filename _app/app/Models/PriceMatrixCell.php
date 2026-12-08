<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PriceVersionObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $price_matrix_id
 * @property int $width_max_mm
 * @property int $height_max_mm
 * @property int $amount_minor
 */
#[ObservedBy(PriceVersionObserver::class)]
#[Fillable(['price_matrix_id', 'width_max_mm', 'height_max_mm', 'amount_minor'])]
final class PriceMatrixCell extends Model
{
    #[\Override]
    protected $table = 'price_matrix_cells';

    #[\Override]
    public $timestamps = false;
}

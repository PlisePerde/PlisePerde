<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A staff note on an order. `internal` notes are never shown to the customer (SPR-31).
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $author_user_id
 * @property string $visibility
 * @property string $body
 * @property Carbon|null $created_at
 */
#[Fillable(['order_id', 'author_user_id', 'visibility', 'body', 'created_at'])]
final class OrderNote extends Model
{
    public const string INTERNAL = 'internal';

    public const null UPDATED_AT = null;
}

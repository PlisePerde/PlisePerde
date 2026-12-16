<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int $rating
 * @property string|null $body
 * @property string $author_display_name
 * @property string|null $source
 * @property string $status
 * @property string|null $reject_reason
 * @property string|null $hide_reason
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['order_id', 'user_id', 'locale', 'rating', 'delivery_rating', 'communication_rating', 'installation_rating', 'body', 'author_display_name', 'source', 'status', 'reject_reason', 'hide_reason', 'moderated_by_user_id', 'moderated_at', 'admin_reply', 'redacted_at'])]
final class StoreReview extends Model
{
    use HasPublicId;
}

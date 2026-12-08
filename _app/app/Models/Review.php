<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property int $product_id
 * @property int $order_id
 * @property int $order_item_id
 * @property string $locale
 * @property int $rating
 * @property string|null $title
 * @property string|null $body
 * @property string $author_display_name
 * @property string $status
 * @property string|null $admin_reply
 * @property string|null $reject_reason
 * @property string|null $hide_reason
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['product_id', 'order_id', 'order_item_id', 'user_id', 'locale', 'rating', 'title', 'body', 'author_display_name', 'status', 'reject_reason', 'hide_reason', 'moderated_by_user_id', 'moderated_at', 'admin_reply', 'admin_replied_at', 'helpful_count', 'redacted_at', 'gallery_consent_at'])]
final class Review extends Model
{
    use HasPublicId;
}

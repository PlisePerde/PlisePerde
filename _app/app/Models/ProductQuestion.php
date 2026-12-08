<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductQuestionStatus;
use App\Models\Concerns\HasPublicId;
use App\Observers\ProductQuestionCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property int $product_id
 * @property int|null $user_id
 * @property string $locale
 * @property string|null $asker_email
 * @property string $asker_display_name
 * @property string $question
 * @property string|null $answer
 * @property ProductQuestionStatus $status
 * @property int $helpful_count
 * @property int $unhelpful_count
 */
#[ObservedBy(ProductQuestionCacheObserver::class)]
#[Fillable(['product_id', 'user_id', 'asker_email', 'asker_display_name', 'locale', 'question', 'answer', 'answered_by_user_id', 'answered_at', 'status', 'reject_reason', 'helpful_count', 'unhelpful_count', 'redacted_at'])]
final class ProductQuestion extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['status' => ProductQuestionStatus::class];
    }
}

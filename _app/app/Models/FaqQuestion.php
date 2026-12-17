<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FaqQuestionStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A question a visitor sent from the FAQ search (spec 097). Private: the asker's e-mail carries the answer and is never shown.
 *
 * @property int $id
 * @property string $public_id
 * @property string $locale
 * @property string $asker_name
 * @property string|null $asker_email emptied when the asker's account is erased
 * @property string $question
 * @property string|null $asked_on the site address the question was sent from
 * @property string|null $answer
 * @property int|null $answered_by_user_id
 * @property Carbon|null $answered_at
 * @property FaqQuestionStatus $status
 * @property string|null $listed_on the SEO target key whose FAQ list holds the question (`SeoTarget::key()`)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['locale', 'asker_name', 'asker_email', 'question', 'asked_on', 'answer', 'answered_by_user_id', 'answered_at', 'status', 'listed_on'])]
final class FaqQuestion extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['status' => FaqQuestionStatus::class, 'answered_at' => 'datetime'];
    }
}

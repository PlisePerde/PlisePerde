<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Moderation state of a product question (`product_questions.status`): only a published one is public.
 */
enum ProductQuestionStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Pending = 'pending';
    case Answered = 'answered';
    case Published = 'published';
    case Rejected = 'rejected';

    public static function labelGroup(): string
    {
        return 'admin.questions.statuses';
    }
}

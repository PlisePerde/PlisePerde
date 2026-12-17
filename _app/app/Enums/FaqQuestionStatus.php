<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * State of a question sent from the FAQ search (`faq_questions.status`, spec 097): waiting, answered by e-mail, or set aside.
 */
enum FaqQuestionStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Pending = 'pending';
    case Answered = 'answered';
    case Rejected = 'rejected';

    public static function labelGroup(): string
    {
        return 'faq_questions.statuses';
    }
}

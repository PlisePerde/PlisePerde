<?php

declare(strict_types=1);

namespace App\Filament\Resources\FaqQuestions\Pages;

use App\Filament\Resources\FaqQuestions\FaqQuestionActions;
use App\Filament\Resources\FaqQuestions\FaqQuestionResource;
use Filament\Resources\Pages\ViewRecord;

/**
 * One question with the moderator's three steps in the header; the panel alert of a new question opens here.
 */
final class ViewFaqQuestion extends ViewRecord
{
    #[\Override]
    protected static string $resource = FaqQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [FaqQuestionActions::answer(), FaqQuestionActions::addToFaq(), FaqQuestionActions::reject()];
    }
}

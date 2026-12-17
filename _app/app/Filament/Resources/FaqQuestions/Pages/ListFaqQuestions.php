<?php

declare(strict_types=1);

namespace App\Filament\Resources\FaqQuestions\Pages;

use App\Filament\Resources\FaqQuestions\FaqQuestionResource;
use Filament\Resources\Pages\ListRecords;

final class ListFaqQuestions extends ListRecords
{
    #[\Override]
    protected static string $resource = FaqQuestionResource::class;
}

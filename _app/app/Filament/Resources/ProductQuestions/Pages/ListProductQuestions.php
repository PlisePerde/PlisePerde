<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductQuestions\Pages;

use App\Enums\ProductQuestionStatus;
use App\Filament\Resources\ProductQuestions\ProductQuestionResource;
use App\Filament\Support\ModerationQueueTabs;
use App\Models\ProductQuestion;
use App\Services\Questions\ProductQuestionService;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Number;

final class ListProductQuestions extends ListRecords
{
    #[\Override]
    protected static string $resource = ProductQuestionResource::class;

    /**
     * The average time to the first answer, the service measure of the question queue (YRM-44).
     */
    #[\Override]
    public function getSubheading(): string
    {
        $days = config()->integer('reviews.response_time_report_days');
        $hours = app(ProductQuestionService::class)->averageAnswerHours($days);

        return __('admin_moderation.average_answer_time', ['days' => $days]).': '.($hours === null ? __('admin_moderation.no_answers') : __('admin_moderation.hours', ['hours' => Number::format($hours, maxPrecision: 1, locale: app()->getLocale())]));
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return ModerationQueueTabs::for(ProductQuestion::class, ProductQuestionStatus::Pending);
    }
}

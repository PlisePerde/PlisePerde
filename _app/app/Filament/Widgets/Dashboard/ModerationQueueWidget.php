<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\ProductQuestionStatus;
use App\Filament\Resources\ProductQuestions\ProductQuestionResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\StoreReviews\StoreReviewResource;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Filament\Resources\Resource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

/**
 * W7: how many product reviews, store reviews and product questions wait for moderation and how long the oldest has waited
 * (admin-dashboard-widgets.md §6.8, K-11). Only counts and an age: no text, e-mail address or author name is read.
 */
final class ModerationQueueWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    private const string PENDING = 'pending';

    #[\Override]
    protected static ?int $sort = 8;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:ModerationQueueWidget', 'moderate_reviews');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.moderation.heading');
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $queues = [
            'reviews' => ['table' => 'reviews', 'status' => self::PENDING, 'resource' => ReviewResource::class, 'permission' => 'ViewAny:Review'],
            'store_reviews' => ['table' => 'store_reviews', 'status' => self::PENDING, 'resource' => StoreReviewResource::class, 'permission' => 'ViewAny:StoreReview'],
            'questions' => ['table' => 'product_questions', 'status' => ProductQuestionStatus::Pending->value, 'resource' => ProductQuestionResource::class, 'permission' => 'ViewAny:ProductQuestion'],
        ];
        $stats = [];

        foreach ($queues as $key => $queue) {
            if (! DashboardWidgetAccess::allows($queue['permission'])) {
                continue;
            }

            $row = DB::table($queue['table'])->where('status', $queue['status'])->selectRaw('count(*) as total, min(created_at) as oldest')->first();
            $total = (int) ($row->total ?? 0);
            /** @var class-string<resource> $resource */
            $resource = $queue['resource'];

            $stats[] = Stat::make(__('admin_dashboard.moderation.'.$key), (string) $total)
                ->description($total > 0 && $row?->oldest !== null ? trans()->string('admin_dashboard.moderation.oldest', ['age' => Carbon::parse((string) $row->oldest, 'UTC')->diffForHumans(now(), ['parts' => 1, 'syntax' => CarbonInterface::DIFF_ABSOLUTE])]) : null)
                ->color($total > 0 ? 'warning' : 'success')
                ->url($resource::getUrl('index', ['filters' => ['status' => ['value' => $queue['status']]]]));
        }

        return $stats;
    }
}

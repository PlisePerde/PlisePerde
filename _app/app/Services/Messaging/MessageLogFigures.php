<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Enums\MessageLogStatus;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sent, failed, bounced and held-back messages of today and of the last seven shop days (BH-03).
 */
final readonly class MessageLogFigures
{
    private const int WEEK_DAYS = 7;

    private const int PERCENT = 100;

    public function __construct(private GeneralSettings $general) {}

    /**
     * @return array<string, array{from: string, counts: array<string, int>, trouble: bool}> keyed `today` and `week`
     */
    public function summary(): array
    {
        $today = CarbonImmutable::now($this->general->timezone)->startOfDay();

        return ['today' => $this->since($today), 'week' => $this->since($today->subDays(self::WEEK_DAYS - 1))];
    }

    /**
     * @return list<string> the statuses one figure counts
     */
    public function statuses(string $figure): array
    {
        return match ($figure) {
            'sent' => [MessageLogStatus::Sent->value, MessageLogStatus::Delivered->value, MessageLogStatus::Opened->value, MessageLogStatus::Clicked->value],
            'failed' => [MessageLogStatus::Failed->value],
            'bounced' => [MessageLogStatus::Bounced->value],
            default => [MessageLogStatus::Blocked->value],
        };
    }

    /**
     * @return array{from: string, counts: array<string, int>, trouble: bool}
     */
    private function since(CarbonImmutable $day): array
    {
        $byStatus = DB::table('message_logs')->where('queued_at', '>=', $day->utc())->groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');
        $counts = [];

        foreach (['sent', 'failed', 'bounced', 'blocked'] as $figure) {
            $counts[$figure] = array_sum(array_map(static fn (string $status): int => (int) ($byStatus[$status] ?? 0), $this->statuses($figure)));
        }

        $lost = $counts['failed'] + $counts['bounced'];
        $attempted = $lost + $counts['sent'];

        return ['from' => $day->toDateString(), 'counts' => $counts, 'trouble' => $attempted > 0 && $lost * self::PERCENT >= config()->integer('message_logs.failure_warning_percent') * $attempted];
    }
}

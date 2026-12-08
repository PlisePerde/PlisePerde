<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Contracts\AutomationInterface;
use App\Services\Inventory\StockAlertService;
use App\Services\Reviews\ReviewInvites;
use App\Settings\AutomationSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Every automation card of /admin/automation/ in one list (OTM-01): the engine-driven ones and the ones that keep their own runner.
 * Switching one off also cancels its steps that are still waiting (OTM-07).
 */
final readonly class AutomationRegistry
{
    public const int STATS_DAYS = 30;

    private const array COUNTED_FROM_MESSAGES = ['review_invite', 'back_in_stock'];

    private const array UNMEASURED = ['low_stock'];

    public function __construct(private AutomationSettings $settings, private BankTransferReminderAutomation $bankTransfer) {}

    /**
     * @return array<string, AutomationInterface> keyed by automation key
     */
    public function all(): array
    {
        $automations = [
            new RunnerAutomation('abandoned_cart', 'abandoned_checkout', 'commercial', app(AbandonedCartTargets::class)->order(), 'abandoned_cart', 'abandoned_cart', static fn (CarbonImmutable $now): int => app(AbandonedCartRunner::class)->run()),
            new RunnerAutomation('review_invite', 'review_invite', 'transactional', ['email'], 'review_invite', 'review_invite', static fn (CarbonImmutable $now): int => app(ReviewInvites::class)->run()),
            new RunnerAutomation('back_in_stock', 'back_in_stock', 'transactional', ['email'], 'back_in_stock', 'back_in_stock', static fn (CarbonImmutable $now): int => app(BackInStockService::class)->notifyDue()),
            new RunnerAutomation('low_stock', 'low_stock', 'internal', ['panel'], 'low_stock', null, static function (CarbonImmutable $now): int {
                $result = app(StockAlertService::class)->evaluate();

                return $result['opened'] + $result['escalated'];
            }),
            $this->bankTransfer,
        ];

        $keyed = [];

        foreach ($automations as $automation) {
            $keyed[$automation->key()] = $automation;
        }

        return $keyed;
    }

    public function find(string $key): AutomationInterface
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException('Unknown automation '.$key);
    }

    public function isOn(AutomationInterface $automation): bool
    {
        return (bool) ($this->settings->{$automation->settingName().'_enabled'} ?? false);
    }

    public function switchTo(AutomationInterface $automation, bool $on): void
    {
        $this->settings->{$automation->settingName().'_enabled'} = $on;
        $this->settings->save();

        if (! $on) {
            $this->cancelWaitingSteps($automation);
        }
    }

    public function cancelWaitingSteps(AutomationInterface $automation): void
    {
        DB::table('automation_runs')->where('automation_key', $automation->runKey())->where('status', 'scheduled')
            ->update(['status' => 'skipped', 'skip_reason' => 'automation_off', 'executed_at' => now()]);
    }

    /**
     * Run outcomes of the last 30 days by status (OTM-17); test sends are never counted. The runners that keep no run rows
     * are counted from the message log, which does not know what was passed over; the in-panel stock warning sends nothing.
     *
     * @return array{sent: int, skipped: int|null, failed: int}|null null when nothing measures the automation
     */
    public function stats(AutomationInterface $automation): ?array
    {
        if (in_array($automation->key(), self::UNMEASURED, true)) {
            return null;
        }

        return in_array($automation->key(), self::COUNTED_FROM_MESSAGES, true) ? $this->messageStats((string) $automation->templateKey()) : $this->runStats($automation);
    }

    /**
     * @return array{sent: int, skipped: int, failed: int}
     */
    private function runStats(AutomationInterface $automation): array
    {
        $rows = DB::table('automation_runs')->where('automation_key', $automation->runKey())->where('scheduled_at', '>=', now()->subDays(self::STATS_DAYS))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return ['sent' => (int) ($rows['sent'] ?? 0), 'skipped' => (int) ($rows['skipped'] ?? 0), 'failed' => (int) ($rows['failed'] ?? 0)];
    }

    /**
     * @return array{sent: int, skipped: null, failed: int}
     */
    private function messageStats(string $templateKey): array
    {
        $rows = DB::table('message_logs')->where('template_key', $templateKey)->where('queued_at', '>=', now()->subDays(self::STATS_DAYS))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $sum = static fn (array $statuses): int => array_sum(array_map(static fn (string $status): int => (int) ($rows[$status] ?? 0), $statuses));

        return ['sent' => $sum(['sent', 'delivered', 'opened', 'clicked']), 'skipped' => null, 'failed' => $sum(['failed', 'bounced'])];
    }
}

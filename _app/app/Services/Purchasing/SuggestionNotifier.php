<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Contracts\AdminLinks;
use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Enums\UserStatus;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Settings\PurchasingSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Daily purchase suggestion run (docs/03-domain/purchasing.md SAT-22, SAT-25). Once per calendar day (SAT-22 says daily; weekends are not skipped), at the configured time,
 * every staff member who may see purchase orders gets one in-app notification when anything is low. It never creates an order.
 */
final readonly class SuggestionNotifier
{
    public function __construct(private PurchaseSuggestions $suggestions, private PurchasingSettings $settings, private GeneralSettings $general) {}

    /**
     * Due from the configured time on until the day's run has been recorded, so a scheduler that missed the exact minute still
     * sends the day's suggestion once (the day key is written by run()).
     */
    public function isDue(): bool
    {
        $now = now($this->general->timezone);

        return $now->format('H:i') >= $this->runTime() && ! Cache::has($this->dayKey($now->toDateString()));
    }

    /**
     * @return int number of users notified
     */
    public function run(): int
    {
        if (! Cache::add($this->dayKey(now($this->general->timezone)->toDateString()), true, now()->addDays((int) config('notification_limits.suggestion_day_marker_days')))) {
            return 0;
        }

        try {
            return $this->notify();
        } catch (Throwable $exception) {
            // The day key was taken before the work; a failed run gives it back so the next scheduler tick tries the day again.
            Cache::forget($this->dayKey(now($this->general->timezone)->toDateString()));

            throw $exception;
        }
    }

    /**
     * A new low-stock alert also proposes what to buy at once, besides the daily run (SAT-22).
     *
     * @return int number of users notified
     */
    public function notify(): int
    {
        $groups = $this->suggestions->compute();

        if ($groups === []) {
            return 0;
        }

        // Staff notifications are Turkish whoever triggered the run (Q-29).
        $locale = config()->string('app.locale');

        $materials = array_sum(array_map(static fn (array $group): int => count($group['items']), $groups));
        $recipients = User::query()->where('status', UserStatus::Active->value)->whereNull('anonymized_at')->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get()->filter(static fn (User $user): bool => $user->can('viewAny', PurchaseOrder::class));

        foreach ($recipients as $user) {
            app(StaffInbox::class)->deliver($user, new StaffNotice(
                (string) __('admin.suggestions.notification', ['materials' => $materials, 'suppliers' => count($groups)], $locale),
                StaffNoticeLevel::Info,
                implode(', ', array_column($groups, 'supplier')),
                (string) __('admin.suggestions.open', [], $locale),
                app(AdminLinks::class)->purchaseSuggestions(),
            ));
        }

        return $recipients->count();
    }

    /**
     * The configured time as zero-padded H:i, so "6:00" and "06:00" compare the same way against the clock.
     */
    private function runTime(): string
    {
        return Carbon::parse($this->settings->suggestion_run_time)->format('H:i');
    }

    private function dayKey(string $day): string
    {
        return 'purchasing.suggest.'.$day;
    }
}

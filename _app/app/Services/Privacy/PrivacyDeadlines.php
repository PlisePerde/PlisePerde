<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Warns the staff who may see personal data before a data request runs out of time, and every day after it did (RET-12,
 * AC-LEG-10). One notice per request and day; the notice carries no personal data, only the due date.
 */
final readonly class PrivacyDeadlines
{
    private const string PERMISSION = 'view_personal_data';

    /**
     * @return int number of requests that were announced
     */
    public function warn(): int
    {
        $today = Carbon::today();
        $until = $today->copy()->addDays(config()->integer('privacy_requests.warn_days_before_due'));
        $announced = 0;

        $open = DB::table('privacy_requests')->whereIn('status', ['received', 'verifying', 'in_progress'])->where('due_date', '<=', $until->toDateString())->orderBy('due_date')->get(['id', 'due_date']);

        foreach ($open as $request) {
            if (! Cache::add('privacy-deadline:'.$request->id.':'.$today->toDateString(), true, now()->addDay())) {
                continue;
            }

            $due = Carbon::parse((string) $request->due_date);
            $text = $due->lt($today)
                ? (string) __('privacy_request.staff.overdue', ['date' => $due->format(config()->string('regional.date_format'))], 'tr')
                : trans_choice('privacy_request.staff.due_soon', (int) $today->diffInDays($due), ['days' => (int) $today->diffInDays($due), 'date' => $due->format(config()->string('regional.date_format'))], 'tr');

            $this->notifyStaff($text, $due->lt($today));
            $announced++;
        }

        return $announced;
    }

    private function notifyStaff(string $text, bool $overdue): void
    {
        try {
            foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $user) {
                if ($user->can(self::PERMISSION)) {
                    app(StaffInbox::class)->deliver($user, new StaffNotice($text, $overdue ? StaffNoticeLevel::Danger : StaffNoticeLevel::Warning));
                }
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}

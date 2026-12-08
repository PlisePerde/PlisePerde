<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Contracts\AdminLinks;
use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Mail\LowRatingMail;
use App\Models\User;
use App\Settings\AutomationSettings;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Low-rating alert (docs/03-domain/reviews-qa.md YRM-19, YRM-34): a rating at or below the threshold notifies the active staff who
 * moderate reviews and may list the reviews, in the panel and, when `staff_mail_low_rating_enabled` is on, by e-mail. It never changes whether the review is published, and a failure here
 * never undoes the saved review.
 */
final readonly class LowRatingAlert
{
    public function __construct(private AutomationSettings $settings) {}

    /**
     * @param  'product'|'store'  $kind
     */
    public function raise(string $kind, int $rating): int
    {
        if ($rating > $this->settings->low_rating_alert_threshold) {
            return 0;
        }

        $store = $kind === 'store';
        $links = app(AdminLinks::class);

        // The review is already saved: an alert that cannot even build its link must not undo that.
        try {
            $url = $links->reviews($store);
        } catch (Throwable $exception) {
            report($exception);

            return 0;
        }

        $sent = 0;

        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $user) {
            if (! $user->can('moderate_reviews') || ! $links->mayListReviews($user, $store)) {
                continue;
            }

            try {
                app(StaffInbox::class)->deliver($user, new StaffNotice((string) __('admin.low_rating.title', ['rating' => $rating, 'kind' => __('admin.low_rating.kinds.'.$kind)]), StaffNoticeLevel::Warning, actionLabel: (string) __('admin.low_rating.open'), actionUrl: $url));
                if ($this->settings->staff_mail_low_rating_enabled) {
                    Mail::to($user->email)->send(new LowRatingMail($rating, $kind, $url));
                }

                $sent++;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $sent;
    }
}

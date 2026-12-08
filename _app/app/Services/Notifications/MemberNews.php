<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Contracts\CustomerInbox;
use App\Data\Notifications\CustomerNotice;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Routing\CustomerPanelPaths;
use Closure;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * What a member finds in the notification list about their returns, requests, visits, answers and stock (spec 073), in their
 * own language. Each piece of news is told once, after the change is committed; a failure is reported and never undoes it.
 * Guests and erased accounts have no list.
 */
final readonly class MemberNews
{
    public function __construct(private CustomerInbox $inbox, private CustomerPanelPaths $paths, private ShopClock $clock) {}

    public function returnStatus(?int $memberId, string $returnPublicId, string $eventId, string $orderNumber, string $status): void
    {
        $this->tell($memberId, 'return:'.$returnPublicId.':'.$eventId, fn (string $language): array => [
            $this->text('return_status', $language, ['number' => $orderNumber, 'status' => $this->word('customer.returns.statuses.'.$status, $language)]),
            $this->paths->returns($language),
        ]);
    }

    public function serviceRequest(?int $memberId, string $requestPublicId, string $status, int $version): void
    {
        $this->tell($memberId, 'service:'.$requestPublicId.':'.$status.'-'.$version, fn (string $language): array => [
            $this->text('service_request', $language, ['status' => $this->word('customer.service.statuses.'.$status, $language)]),
            $this->paths->serviceRequests($language),
        ]);
    }

    /**
     * The words are the subject of the visit's e-mail; an event without one is not announced.
     *
     * @param  string  $step  what makes this message one of a kind for the visit
     */
    public function appointment(Appointment $appointment, string $event, string $step): void
    {
        $subject = 'mail.appointment.subject.'.$event;

        if (! trans()->has($subject)) {
            return;
        }

        $this->tell($appointment->user_id, 'appointment:'.$appointment->public_id.':'.$step, function (string $language) use ($appointment, $subject): array {
            $title = $this->word($subject, $language);
            $start = $appointment->scheduled_start_at;

            return [$start === null ? $title : $title.': '.$this->clock->longDateTime($start), $this->paths->path('appointments', $language)];
        });
    }

    public function reviewReply(?int $memberId, string $reviewPublicId, string $reply, ?string $productUrl): void
    {
        $this->tell($memberId, 'review:'.$reviewPublicId.':'.sha1($reply), fn (string $language): array => [
            $this->text('review_reply', $language),
            $productUrl ?? $this->paths->path('reviews', $language),
        ]);
    }

    public function storeReviewReply(?int $memberId, string $reviewPublicId, string $reply, string $reviewsUrl): void
    {
        $this->tell($memberId, 'store-review:'.$reviewPublicId.':'.sha1($reply), fn (string $language): array => [$this->text('store_review_reply', $language), $reviewsUrl]);
    }

    public function questionAnswered(?int $memberId, string $questionPublicId, ?string $productUrl): void
    {
        $this->tell($memberId, 'question:'.$questionPublicId, fn (string $language): array => [
            $this->text('question_answered', $language),
            $productUrl ?? $this->paths->account($language),
        ]);
    }

    public function backInStock(?int $memberId, string $subscriptionPublicId, string $productUrl): void
    {
        $this->tell($memberId, 'stock:'.$subscriptionPublicId, fn (string $language): array => [$this->text('back_in_stock', $language), $productUrl]);
    }

    /**
     * @param  Closure(string): array{string, string}  $news  title and address in the member's language
     */
    private function tell(?int $memberId, string $once, Closure $news): void
    {
        if ($memberId === null) {
            return;
        }

        DB::afterCommit(function () use ($memberId, $once, $news): void {
            $marker = 'member-news:'.$once;

            try {
                $member = User::query()->whereKey($memberId)->whereNull('anonymized_at')->first();

                if (! $member instanceof User || ! cache()->add($marker, true, now()->addDays(config()->integer('notification_limits.event_marker_days')))) {
                    return;
                }

                $language = $this->paths->memberLocale($member->preferred_locale);
                [$title, $url] = $news($language);

                $this->inbox->deliver($member, new CustomerNotice($title, $this->onThisSite($url), $this->word('customer.orders.view', $language)));
            } catch (Throwable $exception) {
                cache()->forget($marker);
                report($exception);
            }
        });
    }

    /**
     * Every page a notice leads to is the shop's own, so only its path is kept: the list stays on the host being visited.
     */
    private function onThisSite(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }

    /**
     * @param  array<string, string>  $values
     */
    private function text(string $key, string $language, array $values = []): string
    {
        return (string) __('member_news.'.$key, $values, $language);
    }

    private function word(string $key, string $language): string
    {
        return (string) __($key, [], $language);
    }
}

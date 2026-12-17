<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Mail\CustomerNoticeMail;
use App\Mail\ServiceRequestStatusMail;
use App\Models\User;
use App\Services\Messaging\AfterResponse;
use App\Services\Messaging\MessageKey;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\SiteUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use stdClass;
use Throwable;

/**
 * The customer's e-mails about their requests and account. Each one goes out after the change is committed (ADR-0280);
 * a mail that cannot be sent is reported and never undoes or fails the change it tells about.
 */
final readonly class CustomerNotices
{
    /** Service request states the member is told about. */
    private const array SERVICE_STATES = ['submitted', 'triaged', 'info_requested', 'remote_resolved', 'appointment_scheduled', 'part_shipped', 'resolved', 'declined'];

    public function __construct(private CustomerPanelPaths $paths, private MemberNews $news) {}

    public function serviceRequestStatus(string $requestPublicId, string $status, ?string $note = null): void
    {
        if (! in_array($status, self::SERVICE_STATES, true)) {
            return;
        }

        $this->afterCommit(function () use ($requestPublicId, $status, $note): void {
            $request = DB::table('service_requests')->where('public_id', $requestPublicId)->first(['user_id', 'contact_email', 'contact_name', 'version']);

            if (! $request instanceof stdClass) {
                return;
            }

            $user = $request->user_id === null ? null : User::query()->whereKey($request->user_id)->first();
            $locale = $user instanceof User ? $this->localeOf($user) : app()->getLocale();
            $this->news->serviceRequest($user?->id, $requestPublicId, $status, (int) $request->version);
            $values = ['status' => (string) __('customer.service.statuses.'.$status, [], $locale)];
            $this->send($request->contact_email ?? $user?->email, new ServiceRequestStatusMail($locale, (string) $request->contact_name, $values, $this->onSite($this->paths->serviceRequests($this->paths->memberLocale($locale))), $note), MessageKey::of('service_request_status', 'service_request', $requestPublicId, $status.'-'.$request->version, 'mail'));
        });
    }

    private function send(mixed $email, CustomerNoticeMail $mail, ?string $key = null): void
    {
        if (! is_string($email) || $email === '') {
            return;
        }

        Mail::to($email)->send($key === null ? $mail : MessageKey::tag($mail, $key));
    }

    private function localeOf(User $user): string
    {
        return $user->preferred_locale ?? app()->getLocale();
    }

    private function onSite(string $path): string
    {
        return SiteUrl::to($path);
    }

    /**
     * @param  \Closure(): void  $notify
     */
    private function afterCommit(\Closure $notify): void
    {
        DB::afterCommit(static function () use ($notify): void {
            AfterResponse::run(static function () use ($notify): void {
                try {
                    $notify();
                } catch (Throwable $exception) {
                    report($exception);
                }
            });
        });
    }
}

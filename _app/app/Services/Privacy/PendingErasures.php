<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Enums\CustomerNotice;
use App\Exceptions\LastSuperAdminException;
use App\Exceptions\Privacy\AccountDeletionException;
use App\Exceptions\ProtectedAccountException;
use App\Mail\LegalNoticeMail;
use App\Models\User;
use App\Services\Messaging\MessageKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * A deletion request that open work holds back (data-retention.md §4.1 step 2): it stays on record, the member is told, and
 * it is carried out as soon as nothing is open any more, after which the erasure itself tells the member (AccountErasedMail).
 */
final readonly class PendingErasures
{
    public const string WAITING_NOTE = 'waiting_for_open_work';

    public function __construct(private PrivacyRequests $requests, private AccountAnonymizer $anonymizer) {}

    /**
     * Records the waiting request once; asking again while one waits changes nothing.
     */
    public function defer(User $user): void
    {
        $requestId = DB::transaction(function () use ($user): ?int {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();

            if ($this->waitingRequestId($user->id) !== null) {
                return null;
            }

            $id = $this->requests->recordMember($user, 'erasure', false);
            DB::table('privacy_requests')->where('id', $id)->update(['note' => self::WAITING_NOTE]);

            return $id;
        });

        if ($requestId !== null) {
            $mail = new LegalNoticeMail(CustomerNotice::ErasureWaiting, $user->preferred_locale ?? app()->getLocale());
            Mail::to($user->email)->queue(MessageKey::tag($mail, MessageKey::of('legal_notice', 'user', (string) $user->public_id, 'erasure_waiting-'.$requestId, 'mail')));
        }
    }

    public function waitingRequestId(int $userId): ?int
    {
        $id = DB::table('privacy_requests')->where('user_id', $userId)->where('kind', 'erasure')->where('status', 'in_progress')->where('note', self::WAITING_NOTE)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * Carries out every waiting request whose open work is finished.
     *
     * @return int accounts anonymised
     */
    public function apply(): int
    {
        $done = 0;
        $userIds = DB::table('privacy_requests')->where('kind', 'erasure')->where('status', 'in_progress')->where('note', self::WAITING_NOTE)->whereNotNull('user_id')->distinct()->pluck('user_id');

        foreach (User::query()->whereIn('id', $userIds)->get() as $user) {
            if ($user->status === User::STATUS_ANONYMIZED || $this->anonymizer->hasOpenWork($user)) {
                continue;
            }

            try {
                $this->anonymizer->anonymize($user);
            } catch (AccountDeletionException|LastSuperAdminException|ProtectedAccountException $exception) {
                report($exception);

                continue;
            }

            $done++;
        }

        return $done;
    }
}

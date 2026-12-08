<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Enums\CustomerNotice;
use App\Enums\PrivacyAnswerChannel;
use App\Mail\LegalNoticeMail;
use App\Mail\PrivacyRequestVerifyMail;
use App\Models\PrivacyRequest;
use App\Models\User;
use App\Services\Identity\EmailKey;
use App\Services\Messaging\MessageKey;
use App\Services\Routing\TokenPageUrl;
use App\Settings\RetentionSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Keeps the record of every data-subject request and its answer deadline (RET-04, RET-12, KVG). A guest has no login, so the
 * request is held back until they click the link mailed to the address they gave (the proof that it is theirs); a member's
 * request is recorded as it happens. The reply period is the setting `retention.privacy_request_response_days`; until the
 * lawyer confirms it, the legal maximum of 30 days applies (Q-67 recommended default).
 */
final readonly class PrivacyRequests
{
    public const array KINDS = ['export', 'erasure', 'rectification', 'objection', 'portability', 'recipients', 'notify_recipients', 'restriction'];

    /** What the staff member actually did, per kind of request; "nothing_held" fits every kind (ADR 0150). */
    public const array OUTCOMES = [
        'export' => ['export_delivered', 'nothing_held'],
        'erasure' => ['erased', 'nothing_held'],
        'rectification' => ['corrected', 'nothing_held'],
        'objection' => ['objection_applied', 'nothing_held'],
        'portability' => ['export_delivered', 'nothing_held'],
        'recipients' => ['recipients_listed', 'nothing_held'],
        'notify_recipients' => ['recipients_informed', 'nothing_held'],
        'restriction' => ['restriction_applied', 'nothing_held'],
    ];

    public function __construct(private RetentionSettings $retention) {}

    /**
     * A guest's request: stored as `received` and answered only after the address is confirmed.
     */
    public function submitGuest(string $email, string $kind, ?string $description, string $locale): string
    {
        $token = Str::random(48);
        $publicId = Str::upper((string) Str::ulid());

        // The same kind from the same address that staff already work on is not queued twice; the visitor gets the same answer as for a new one (TD-244).
        if (DB::table('privacy_requests')->where('subject_key', SubjectKey::current($email))->where('kind', $kind)->whereIn('status', ['verifying', 'in_progress'])->exists()) {
            return $token;
        }

        DB::table('privacy_requests')->insert([
            'public_id' => $publicId,
            'subject_key' => SubjectKey::current($email),
            'kind' => $kind,
            'status' => 'received',
            'due_date' => $this->dueDate(),
            'contact_email' => EmailKey::of($email),
            'contact_locale' => $locale,
            'description' => $description,
            'verify_token_hash' => hash('sha256', $token),
            'verify_expires_at' => now()->addHours(config()->integer('privacy_requests.verify_link_hours')),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            Mail::to(EmailKey::of($email))->send(new PrivacyRequestVerifyMail($locale, TokenPageUrl::url('privacy_verify', $locale, $token), config()->integer('privacy_requests.verify_link_hours')));
        } catch (Throwable $exception) {
            // No orphan `received` row without a mailed link: the visitor sees the failure and can submit again without a duplicate.
            DB::table('privacy_requests')->where('public_id', $publicId)->delete();

            throw $exception;
        }

        return $token;
    }

    /**
     * True while the mailed link can still be confirmed; changes nothing.
     */
    public function isVerifiable(string $token): bool
    {
        return DB::table('privacy_requests')->where('verify_token_hash', hash('sha256', $token))->where('status', 'received')->where('verify_expires_at', '>', now())->exists();
    }

    /**
     * The link in the mail: the request moves on to the staff check of identity. A used or expired link does nothing.
     */
    public function verify(string $token): bool
    {
        $query = DB::table('privacy_requests')->where('verify_token_hash', hash('sha256', $token))->where('status', 'received')->where('verify_expires_at', '>', now());
        // Clicking the link proves the address is the sender's own, so the member behind it is the subject of the request (TD-244).
        $memberId = $this->memberIdOf((clone $query)->value('contact_email'));

        return $query->update(['status' => 'verifying', 'verified_at' => now(), 'verify_token_hash' => null, 'verify_expires_at' => null, 'updated_at' => now()] + ($memberId === null ? [] : ['user_id' => $memberId])) === 1;
    }

    /**
     * A signed-in member's own request (export, erasure …) as a closed or open record, so the shop can prove it answered in time.
     */
    public function recordMember(User $user, string $kind, bool $completed): int
    {
        return DB::table('privacy_requests')->insertGetId([
            'public_id' => Str::upper((string) Str::ulid()),
            'user_id' => $user->id,
            'subject_key' => SubjectKey::current($user->email),
            'kind' => $kind,
            'status' => $completed ? 'completed' : 'in_progress',
            'verified_at' => now(),
            'due_date' => $this->dueDate(),
            'completed_at' => $completed ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Staff confirmed the identity of a verified guest: the request is now being worked on (`verifying` -> `in_progress`).
     *
     * @return bool false when the request is not waiting for that step
     */
    public function start(int $requestId, int $handledBy): bool
    {
        $query = DB::table('privacy_requests')->where('id', $requestId)->where('status', 'verifying');
        $row = (clone $query)->first(['user_id', 'contact_email']);
        // A request confirmed before the link was matched to a member gets the member now, so the account actions stay in reach (TD-177).
        $memberId = $row === null || $row->user_id !== null ? null : $this->memberIdOf($row->contact_email);

        return $query->update(['status' => 'in_progress', 'handled_by_user_id' => $handledBy, 'updated_at' => now()] + ($memberId === null ? [] : ['user_id' => $memberId])) === 1;
    }

    private function memberIdOf(mixed $email): ?int
    {
        if (! is_string($email) || $email === '') {
            return null;
        }

        $id = User::query()->where('email_key', EmailKey::of($email))->value('id');

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * A staff member closes a request as done: the request must be in progress, the work done (data delivered, erased, corrected,
     * objection applied or nothing held) is named and really happened, and the person receives the written answer.
     *
     * @return bool false when the request is not in progress, the outcome does not fit it, or no answer can be given
     */
    public function complete(int $requestId, int $handledBy, string $outcome, string $note, PrivacyAnswer $answer): bool
    {
        $request = PrivacyRequest::query()->whereKey($requestId)->where('status', 'in_progress')->first();

        if (! $request instanceof PrivacyRequest || ! in_array($outcome, self::OUTCOMES[$request->kind] ?? [], true) || trim($note) === ''
            || app(PrivacyOutcomeGuard::class)->refusal($request, $outcome, $answer->channel) !== null) {
            return false;
        }

        return $this->answerAndClose($request, 'completed', $handledBy, '['.$outcome.'] '.trim($note), $answer);
    }

    /**
     * Refuses a verified request with a reasoned answer to the person.
     *
     * @return bool false when the request is closed already or no answer can be given
     */
    public function reject(int $requestId, int $handledBy, string $note, PrivacyAnswer $answer): bool
    {
        $request = PrivacyRequest::query()->whereKey($requestId)->whereIn('status', PrivacyRequest::OPEN_STATUSES)->first();

        return $request instanceof PrivacyRequest && trim($note) !== '' && $this->answerAndClose($request, 'rejected', $handledBy, trim($note), $answer);
    }

    /**
     * The answer is queued first and the contact data cleared only after that: when the message cannot be queued the request
     * stays open with the address it needs (CODE-44 keeps the mail outside the transaction). Its message key stops a repeat.
     */
    private function answerAndClose(PrivacyRequest $request, string $status, int $handledBy, string $note, PrivacyAnswer $answer): bool
    {
        $text = trim($answer->text);
        $row = DB::table('privacy_requests')->where('id', $request->id)->whereIn('status', PrivacyRequest::OPEN_STATUSES)->first(['user_id', 'contact_email', 'contact_locale', 'public_id']);

        if ($text === '' || $row === null) {
            return false;
        }

        if ($answer->channel === PrivacyAnswerChannel::Email) {
            $member = $row->user_id === null ? null : User::query()->whereKey($row->user_id)->first();
            $address = is_string($row->contact_email) && $row->contact_email !== '' ? $row->contact_email : (string) $member?->email;

            if ($address === '' || $member?->status === User::STATUS_ANONYMIZED) {
                return false;
            }

            $language = (string) ($member->preferred_locale ?? $row->contact_locale ?? config()->string('app.locale'));
            $mail = new LegalNoticeMail($status === 'completed' ? CustomerNotice::PrivacyRequestAnswered : CustomerNotice::PrivacyRequestRefused, $language, ['number' => (string) $row->public_id, 'answer' => $text]);
            Mail::to($address)->queue(MessageKey::tag($mail, MessageKey::of('legal_notice', 'privacy_request', (string) $row->public_id, $status, 'mail')));
        }

        return DB::transaction(function () use ($request, $status, $handledBy, $note, $answer, $text): bool {
            if (! $this->close($request->id, $status, $handledBy, $note)) {
                return false;
            }

            DB::table('privacy_requests')->where('id', $request->id)->update(['response_channel' => $answer->channel->value, 'response_text' => $text, 'responded_at' => now()]);

            return true;
        });
    }

    /**
     * The sender could not be verified: nothing is shared, and the address that asked gets the reasoned answer before the
     * contact data is cleared (kvkk-gdpr.md edge case).
     *
     * @return bool false when the request is not waiting for verification
     */
    public function rejectUnverified(int $requestId, int $handledBy, string $reason): bool
    {
        $request = DB::table('privacy_requests')->where('id', $requestId)->whereIn('status', ['received', 'verifying'])->first(['contact_email', 'contact_locale']);

        if ($request === null || trim($reason) === '') {
            return false;
        }

        if (! $this->close($requestId, 'rejected_unverified', $handledBy, trim($reason))) {
            return false;
        }

        if (is_string($request->contact_email) && $request->contact_email !== '') {
            Mail::to($request->contact_email)->queue(new LegalNoticeMail(CustomerNotice::PrivacyRequestRejected, (string) ($request->contact_locale ?? config()->string('app.locale')), ['reason' => trim($reason)]));
        }

        return true;
    }

    /**
     * Closing a request clears the contact data it held; the subject key stays as the proof (data-retention.md).
     *
     * @return bool false when the request was already closed
     */
    public function close(int $requestId, string $status, ?int $handledBy, ?string $note = null): bool
    {
        return DB::table('privacy_requests')->where('id', $requestId)->whereIn('status', ['received', 'verifying', 'in_progress'])->update([
            'status' => $status, 'completed_at' => now(), 'handled_by_user_id' => $handledBy, 'note' => $note,
            'contact_email' => null, 'description' => null, 'verify_token_hash' => null, 'verify_expires_at' => null, 'updated_at' => now(),
        ]) === 1;
    }

    private function dueDate(): string
    {
        $days = $this->retention->privacy_request_response_days ?? config()->integer('privacy_requests.response_days');

        return Carbon::now()->addDays($days)->toDateString();
    }
}

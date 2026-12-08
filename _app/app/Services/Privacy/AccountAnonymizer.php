<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Exceptions\LastSuperAdminException;
use App\Exceptions\Privacy\AccountDeletionException;
use App\Exceptions\ProtectedAccountException;
use App\Mail\AccountErasedMail;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Documents\DocumentArchive;
use App\Services\Messaging\ConsentLedger;
use App\Services\Messaging\MessageKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * "Delete my account" is anonymization (MUS-84): the person is removed from the account, the address book, favourites,
 * alerts, sessions, segments, staff notes, roles, carts and marketing consents; order and invoice records stay for their legal period with
 * their own contact copies (MUS-85) but lose the pseudonymous buyer keys of the first-purchase check (KMP-19a); the dealer number stays on the anonymised row so it is never handed to another dealer (MUS-47); reviews and questions stay under an
 * anonymous name (MUS-88). Kept on purpose, with their basis in ADR-0120: consents and legal acceptances (proof), the audit log (security duty;
 * the account it names is anonymous), returns, service requests and appointments (warranty and service period, contact copies anonymised
 * at the end of that period by the retention job). Open work blocks it (MUS-87).
 */
final readonly class AccountAnonymizer
{
    public function __construct(private ConsentLedger $consents, private AuditLogger $audit, private PrivacyRequests $requests, private DocumentArchive $documents, private PublicAuthorAnonymizer $publicAuthors, private FreeTextReviewNotice $freeText) {}

    /**
     * @throws AccountDeletionException
     * @throws LastSuperAdminException
     * @throws ProtectedAccountException
     */
    public function anonymize(User $user, bool $notify = true): void
    {
        if ($user->status === User::STATUS_ANONYMIZED) {
            throw AccountDeletionException::alreadyAnonymized();
        }

        // The developer's maintenance account is never erased, whoever asks and whatever job runs (CK-029).
        if ($user->is_protected) {
            throw ProtectedAccountException::create();
        }

        // Erasing the account removes its roles with a bulk delete that skips the role-detached guard, so the last super admin is refused here (ADR 0028).
        if ($user->isLastSuperAdmin()) {
            throw LastSuperAdminException::create();
        }

        $address = (string) $user->email;
        $locale = $user->preferred_locale ?? app()->getLocale();

        DB::transaction(function () use ($user): void {
            // The open-work check, the consent withdrawal and the erasure request share one transaction with the erasure itself: a failure leaves nothing half done.
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();

            if ($this->hasOpenWork($user)) {
                throw AccountDeletionException::openWork();
            }

            $this->withdrawMarketing($user);
            // A request that waited for open work is the one that is now carried out; otherwise a new one is recorded.
            $requestId = DB::table('privacy_requests')->where('user_id', $user->id)->where('kind', 'erasure')->where('status', 'in_progress')->value('id');
            $requestId = $requestId === null ? $this->requests->recordMember($user, 'erasure', false) : (int) $requestId;

            // Table names and row counts only: the record of what this erasure touched (data-retention.md §4.1, `erasure_scope_snapshot`).
            $scope = [
                'customer_addresses' => DB::table('customer_addresses')->where('user_id', $user->id)->delete(),
                'favorites' => DB::table('favorites')->where('user_id', $user->id)->delete(),
                'back_in_stock_subscriptions' => DB::table('back_in_stock_subscriptions')->where('user_id', $user->id)->update(['status' => 'cancelled', 'closed_reason' => 'account_deleted', 'active_key' => null, 'recipient_key' => hash('sha256', 'deleted:'.$user->id), 'updated_at' => now()]),
                'automation_runs' => DB::table('automation_runs')->where('user_id', $user->id)->whereIn('status', ['scheduled', 'failed'])->update(['status' => 'skipped', 'skip_reason' => 'recipient_anonymized', 'executed_at' => now()]),
                'order_buyer_keys' => DB::table('order_buyer_keys')->whereIn('order_id', DB::table('orders')->where('user_id', $user->id)->select('id'))->delete(),
                'sessions' => DB::table('sessions')->where('user_id', $user->id)->delete(),
                'otp_codes' => DB::table('otp_codes')->where('user_id', $user->id)->delete(),
                'notifications' => DB::table('notifications')->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->id)->delete(),
                'segment_members' => DB::table('segment_members')->where('user_id', $user->id)->delete(),
                'customer_notes' => DB::table('customer_notes')->where('user_id', $user->id)->delete(),
                'model_has_roles' => DB::table('model_has_roles')->where('model_type', $user->getMorphClass())->where('model_id', $user->id)->delete(),
                'model_has_permissions' => DB::table('model_has_permissions')->where('model_type', $user->getMorphClass())->where('model_id', $user->id)->delete(),
                'carts' => $this->releaseCarts($user),
                ...$this->publicAuthors->anonymize($user),
            ];
            $scope['users'] = DB::table('users')->where('id', $user->id)->update([
                'name' => (string) __('customer.privacy.anonymous_author'), 'first_name' => null, 'last_name' => null,
                'email' => 'anonymized-'.Str::lower((string) Str::ulid()).'@invalid.example', 'email_key' => hash('sha256', 'deleted:'.$user->id.':'.Str::random(16)),
                // The dealer number stays: invoices and orders keep their dealer link and the number is never given to anyone else; only active accounts sign in.
                'phone' => null, 'phone_verified_at' => null, 'pending_email' => null, 'pending_phone' => null, 'country_code' => null, 'customer_group_id' => null,
                'password' => Hash::make(Str::random(64)), 'remember_token' => null, 'app_authentication_secret' => null, 'app_authentication_recovery_codes' => null, 'has_email_authentication' => false,
                'status' => User::STATUS_ANONYMIZED, 'anonymized_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('privacy_requests')->where('id', $requestId)->update(['erasure_scope_snapshot' => json_encode($scope, JSON_THROW_ON_ERROR)]);

            // The proof that the request was answered is written with the erasure itself (RET-06).
            $this->requests->close($requestId, 'completed', null);
            $this->audit->record('privacy', 'account_anonymized', 'Account anonymized at the member\'s request', ['reference' => $user->public_id], $user, $user);
        });

        // Stored documents that are no legal record go with the account; contract, delivery and warranty evidence stays (DOK-34).
        $this->documents->purgeForUser($user->id);

        // MUS-89: the person learns the result at the address the account had; a replay after a restore tells nobody anything new.
        if ($notify) {
            Mail::to($address)->queue(MessageKey::tag(new AccountErasedMail($locale), MessageKey::of('account_erased', 'user', (string) $user->public_id, '1', 'mail')));
        }

        Storage::disk('local')->deleteDirectory(config()->string('privacy.export_directory').'/'.$user->public_id);
        $this->freeText->send($user);
    }

    /**
     * A cart cannot be left under the person's name: it loses the account and gets a throw-away guest key nobody can use again; one that was not
     * bought is closed, and the contact address of its checkout recovery is dropped.
     */
    private function releaseCarts(User $user): int
    {
        $carts = DB::table('carts')->where('user_id', $user->id)->pluck('id')->all();

        if ($carts === []) {
            return 0;
        }

        DB::table('abandoned_checkouts')->whereIn('cart_id', $carts)->delete();

        foreach ($carts as $cartId) {
            DB::table('carts')->where('id', $cartId)->update([
                'user_id' => null, 'guest_token_hash' => hash('sha256', 'deleted:'.$cartId.':'.Str::random(32)), 'updated_at' => now(),
            ]);
        }

        DB::table('carts')->whereIn('id', $carts)->whereIn('status', ['active', 'checking_out'])->update(['status' => 'expired']);

        return count($carts);
    }

    /**
     * An order that is neither completed nor cancelled, an unclosed return or service request (MUS-87), or a refund whose
     * money is still on its way (data-retention.md §4.1).
     */
    public function hasOpenWork(User $user): bool
    {
        return DB::table('orders')->where('user_id', $user->id)->whereNotIn('status', OrderStatus::finalValues())->exists()
            || DB::table('returns')->where('user_id', $user->id)->whereNull('closed_at')->whereNotIn('status', ReturnStatus::finishedValues())->exists()
            || DB::table('service_requests')->where('user_id', $user->id)->whereNull('closed_at')->exists()
            || DB::table('payment_operations as o')->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')->join('orders as r', 'r.id', '=', 'a.order_id')
                ->where('r.user_id', $user->id)->where('o.kind', 'refund')->whereNotIn('o.status', ['succeeded', 'failed'])->exists();
    }

    /**
     * Marketing permission ends with the account: a withdrawal row is appended for every channel the member had granted.
     */
    private function withdrawMarketing(User $user): void
    {
        $granted = DB::table('consents')->where('user_id', $user->id)->where('action', 'granted')->get(['recipient_key', 'channel', 'legal_document_version_id'])->unique(static fn (object $row): string => $row->recipient_key.'|'.$row->channel);

        foreach ($granted as $row) {
            $this->consents->withdraw((string) $row->recipient_key, (string) $row->channel, (int) $row->legal_document_version_id, 'account_deleted', $user->id);
        }
    }
}

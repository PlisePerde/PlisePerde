<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Enums\LegalVersionStatus;
use App\Exceptions\Legal\LegalVersionException;
use App\Services\Cache\CacheVersions;
use App\Services\Content\RichText;
use App\Services\Messaging\ConsentTexts;
use App\Services\Outbox\Outbox;
use App\Settings\LegalSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Life cycle of a legal text per document and language: draft, legal review, approved, published, retired
 * (docs/08-legal/legal-pages.md §2, YSL-05, YSL-06, YSL-10, YSL-11). A published text never changes; a correction is a new version.
 */
final class LegalVersionService
{
    /** The private disk the approval proof (the lawyer's signed approval) lives on. */
    public const string PROOF_DISK = 'local';

    private const string COOKIE_POLICY = 'cookie_policy';

    /** The `drafted_by` value of a text written by staff (the AI draft path passes its own value). */
    public const string DRAFTED_BY_HUMAN = 'human';

    public function createDraft(int $documentId, string $locale, string $body, string $draftedBy = self::DRAFTED_BY_HUMAN, ?int $actorUserId = null): int
    {
        $body = $this->safeBody($body);
        LegalPlaceholders::assertKnown($body);

        return DB::transaction(function () use ($documentId, $locale, $body, $draftedBy, $actorUserId): int {
            $next = (int) DB::table('legal_document_versions')->where('legal_document_id', $documentId)->where('locale', $locale)->max('version_no') + 1;

            return DB::table('legal_document_versions')->insertGetId([
                'legal_document_id' => $documentId,
                'locale' => $locale,
                'version_no' => $next,
                'body' => $body,
                'content_hash' => hash('sha256', $body),
                'status' => LegalVersionStatus::Draft->value,
                'drafted_by' => $draftedBy,
                'edited_by_user_id' => $actorUserId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * An AI-written text always enters as a draft (YSL-08); the person who asked for it counts as its editor, so they cannot approve it (YSL-07).
     */
    public function createAiDraft(int $documentId, string $locale, string $body, int $requestedByUserId): int
    {
        return $this->createDraft($documentId, $locale, $body, 'ai', $requestedByUserId);
    }

    /**
     * Edits a draft. Editing an approved text sends it back to draft and drops the approval, because the approved hash no longer matches.
     */
    public function edit(int $versionId, string $body, ?int $actorUserId = null): void
    {
        $body = $this->safeBody($body);
        LegalPlaceholders::assertKnown($body);

        DB::transaction(function () use ($versionId, $body, $actorUserId): void {
            $row = $this->lock($versionId);

            if (! in_array($row->status, [LegalVersionStatus::Draft->value, LegalVersionStatus::Approved->value], true)) {
                throw LegalVersionException::wrongState('edit', (string) $row->status);
            }

            $values = ['body' => $body, 'content_hash' => hash('sha256', $body), 'edited_by_user_id' => $actorUserId ?? $row->edited_by_user_id, 'updated_at' => now()];

            if ($row->status === LegalVersionStatus::Approved->value) {
                $values += ['status' => LegalVersionStatus::Draft->value, 'approved_at' => null, 'approver_name' => null, 'approver_title' => null, 'approved_by_user_id' => null, 'approval_note' => null, 'approval_proof_path' => null, 'approval_proof_sha256' => null, 'effective_at' => null];
            }

            DB::table('legal_document_versions')->where('id', $versionId)->update($values);
        });
    }

    public function submitForReview(int $versionId): void
    {
        $this->move($versionId, LegalVersionStatus::Draft->value, ['status' => LegalVersionStatus::InLegalReview->value], 'submit');
    }

    public function requestChanges(int $versionId): void
    {
        $this->move($versionId, LegalVersionStatus::InLegalReview->value, ['status' => LegalVersionStatus::Draft->value], 'return');
    }

    /**
     * Records the lawyer's approval of exactly the text under review.
     */
    public function recordApproval(int $versionId, int $actorUserId, string $approverName, ?string $approverTitle, ?string $note = null, ?string $proofPath = null): void
    {
        // The four-eyes check runs under the same row lock as the state change, so a concurrent edit cannot slip past it.
        DB::transaction(function () use ($versionId, $actorUserId, $approverName, $approverTitle, $note, $proofPath): void {
            if ($this->lock($versionId)->edited_by_user_id === $actorUserId) {
                throw LegalVersionException::selfApproval();
            }

            $this->move($versionId, LegalVersionStatus::InLegalReview->value, [
                'status' => LegalVersionStatus::Approved->value,
                'approver_name' => $approverName,
                'approver_title' => $approverTitle,
                'approved_by_user_id' => $actorUserId,
                'approval_note' => $note,
                'approval_proof_path' => $proofPath,
                'approval_proof_sha256' => $proofPath === null ? null : hash('sha256', (string) Storage::disk(self::PROOF_DISK)->get($proofPath)),
                'approved_at' => now(),
            ], 'approve');
        });
    }

    /**
     * Publishes an approved text whose hash still matches, and retires the previous published one of the same document and
     * language. A start in the future only plans the publication (`legal:publish-scheduled` carries it out); a start in the past
     * is refused, since a text cannot apply to orders already placed.
     */
    public function publish(int $versionId, ?\DateTimeInterface $effectiveAt = null, ?int $actorUserId = null): LegalVersionStatus
    {
        $effective = $effectiveAt instanceof \DateTimeInterface ? CarbonImmutable::instance($effectiveAt)->utc() : now();

        if ($effective->lt(now()->subMinutes(config()->integer('legal.publish_past_tolerance_minutes')))) {
            throw LegalVersionException::pastEffectiveDate();
        }

        return $effective->gt(now()) ? $this->schedule($versionId, $effective, $actorUserId) : $this->activate($versionId, $effective, $actorUserId);
    }

    /**
     * Carries out every planned publication whose start has come.
     *
     * @return int versions published
     */
    public function publishDue(): int
    {
        $due = DB::table('legal_document_versions')->where('status', LegalVersionStatus::Approved->value)->whereNotNull('effective_at')->where('effective_at', '<=', now())->orderBy('effective_at')->orderBy('id')->get(['id', 'effective_at']);
        $published = 0;

        foreach ($due as $row) {
            try {
                $this->activate((int) $row->id, CarbonImmutable::parse((string) $row->effective_at, 'UTC'));
                $published++;
            } catch (LegalVersionException $exception) {
                report($exception);
            }
        }

        return $published;
    }

    /**
     * Withdraws a planned publication; the approved words and the approval stay as they are (BR-03).
     */
    public function cancelSchedule(int $versionId): void
    {
        DB::transaction(function () use ($versionId): void {
            $row = $this->lock($versionId);

            if ($row->status !== LegalVersionStatus::Approved->value || $row->effective_at === null) {
                throw LegalVersionException::wrongState('cancel_schedule', (string) $row->status);
            }

            DB::table('legal_document_versions')->where('id', $versionId)->update(['effective_at' => null, 'updated_at' => now()]);
        });
    }

    /**
     * The text a new draft of a language starts from: the published one, else the latest.
     */
    public function startingText(int $documentId, string $locale): ?string
    {
        $versions = static fn () => DB::table('legal_document_versions')->where('legal_document_id', $documentId)->where('locale', $locale);
        $body = $versions()->where('status', LegalVersionStatus::Published->value)->value('body') ?? $versions()->orderByDesc('version_no')->value('body');

        return $body === null ? null : (string) $body;
    }

    /**
     * A rich-text body (CK-023) is HTML and is cleaned to the allow-list before it is stored; a plain text stays exactly as written.
     */
    private function safeBody(string $body): string
    {
        return RichText::isMarkup($body) ? RichText::clean($body) : $body;
    }

    public function publishedText(int $documentId, string $locale): ?string
    {
        $body = DB::table('legal_document_versions')->where('legal_document_id', $documentId)->where('locale', $locale)->where('status', LegalVersionStatus::Published->value)->value('body');

        return $body === null ? null : (string) $body;
    }

    private function schedule(int $versionId, \DateTimeInterface $effectiveAt, ?int $actorUserId): LegalVersionStatus
    {
        DB::transaction(function () use ($versionId, $effectiveAt, $actorUserId): void {
            $this->publishable($versionId);
            DB::table('legal_document_versions')->where('id', $versionId)->update(['effective_at' => $effectiveAt, 'published_by_user_id' => $actorUserId, 'updated_at' => now()]);
        });

        return LegalVersionStatus::Approved;
    }

    /**
     * The locked row of a version that may be published: approved, with the approved words unchanged.
     */
    private function publishable(int $versionId): \stdClass
    {
        $row = $this->lock($versionId);

        if ($row->status !== LegalVersionStatus::Approved->value) {
            throw $row->status === LegalVersionStatus::Draft->value || $row->status === LegalVersionStatus::InLegalReview->value ? LegalVersionException::notApproved() : LegalVersionException::wrongState('publish', (string) $row->status);
        }

        if (hash('sha256', (string) $row->body) !== $row->content_hash) {
            throw LegalVersionException::hashMismatch();
        }

        // A permission text must name who asks for the permission (IYS-07); the name comes from the settings.
        if (DB::table('legal_documents')->where('id', $row->legal_document_id)->value('code_key') === ConsentTexts::DOCUMENT && ! str_contains((string) $row->body, '{seller.title}')) {
            throw LegalVersionException::consentTextWithoutSender();
        }

        return $row;
    }

    private function activate(int $versionId, \DateTimeInterface $effectiveAt, ?int $actorUserId = null): LegalVersionStatus
    {
        DB::transaction(function () use ($versionId, $effectiveAt, $actorUserId): void {
            $row = $this->publishable($versionId);
            $now = now();
            DB::table('legal_document_versions')->where('legal_document_id', $row->legal_document_id)->where('locale', $row->locale)->where('status', LegalVersionStatus::Published->value)
                ->update(['status' => LegalVersionStatus::Retired->value, 'published_key' => null, 'retired_at' => $now, 'updated_at' => $now]);

            DB::table('legal_document_versions')->where('id', $versionId)->update([
                'status' => LegalVersionStatus::Published->value,
                'published_key' => $row->legal_document_id.':'.$row->locale,
                'published_at' => $now,
                'effective_at' => $effectiveAt,
                'published_by_user_id' => $actorUserId ?? $row->published_by_user_id,
                'updated_at' => $now,
            ]);

            // A new cookie policy asks every visitor again: stored choices carry the older number (KVG-14).
            if (DB::table('legal_documents')->where('id', $row->legal_document_id)->value('code_key') === self::COOKIE_POLICY && $this->hadPublished($row)) {
                $settings = app(LegalSettings::class);
                $settings->cookie_consent_version++;
                $settings->save();
            }

            // Members are told when a text they agreed to is replaced by a new version (LEG-03-0123).
            $code = (string) DB::table('legal_documents')->where('id', $row->legal_document_id)->value('code_key');

            if ($row->locale === config()->string('legal.member_notice_locale') && $this->hadPublished($row) && in_array($code, config()->array('legal.member_notice_documents'), true)) {
                app(Outbox::class)->publish('legal.version_published', 'legal_version:'.$versionId, ['document_code' => $code, 'version_id' => $versionId]);
            }

            // Cached storefront pages and the sitemap still name the old version.
            DB::afterCommit(static function (): void {
                app(CacheVersions::class)->bump(CacheVersions::PAGE);
                app(CacheVersions::class)->bump(CacheVersions::SITEMAP);
            });
        });

        return LegalVersionStatus::Published;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function move(int $versionId, string $from, array $values, string $action): void
    {
        DB::transaction(function () use ($versionId, $from, $values, $action): void {
            $row = $this->lock($versionId);

            if ($row->status !== $from) {
                throw LegalVersionException::wrongState($action, (string) $row->status);
            }

            DB::table('legal_document_versions')->where('id', $versionId)->update($values + ['updated_at' => now()]);
        });
    }

    private function hadPublished(\stdClass $row): bool
    {
        return DB::table('legal_document_versions')->where('legal_document_id', $row->legal_document_id)->where('locale', $row->locale)->where('status', LegalVersionStatus::Retired->value)->exists();
    }

    private function lock(int $versionId): \stdClass
    {
        return DB::table('legal_document_versions')->where('id', $versionId)->lockForUpdate()->firstOrFail();
    }
}

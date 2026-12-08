<?php

declare(strict_types=1);

namespace App\Services\Newsletter;

use App\Models\NewsletterSubscriber;
use App\Services\Messaging\Unsubscribe;
use App\Services\Privacy\ConsentProofPurger;
use App\Settings\MessagingSettings;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The two lists an external e-mail tool needs (X-05, admin-content-seo-completion.md section 6). "Sendable": addresses whose
 * current choice is a permission, that are not on the block list and, while the İYS is on, whose permission the İYS holds
 * (IYS-12, IYS-14), each with the proof of the permission and a one-click opt-out link, so a refusal made from the external
 * tool's message reaches the shop's ledger. "Suppressed": every address the tool must not write to.
 */
final readonly class SubscriberExport
{
    public const string SENDABLE = 'sendable';

    public const string SUPPRESSED = 'suppressed';

    private const string CHANNEL = 'email';

    private const int CHUNK = 500;

    /** @var array<string, list<string>> list => header */
    public const array HEADERS = [
        self::SENDABLE => ['email', 'consent_status', 'consented_at', 'consent_source', 'consent_text', 'language', 'iys_status', 'iys_reference', 'iys_synced_at', 'unsubscribe_url'],
        self::SUPPRESSED => ['email', 'reason', 'since'],
    ];

    public function __construct(private MessagingSettings $messaging, private Unsubscribe $unsubscribe) {}

    /**
     * @return Generator<int, list<string>>
     */
    public function rows(string $list): Generator
    {
        return $list === self::SUPPRESSED ? $this->suppressed() : $this->sendable();
    }

    /**
     * @return Generator<int, list<string>>
     */
    private function sendable(): Generator
    {
        $query = $this->current('granted')
            ->whereNotExists(static fn (\Illuminate\Database\Query\Builder $blocked) => $blocked->from('suppression_list')->whereColumn('suppression_list.address_key', 'consents.recipient_key')->where('suppression_list.channel', self::CHANNEL));

        if ($this->messaging->iys_enabled) {
            $query->getQuery()->where('consents.iys_sync_status', 'synced');
        }

        foreach ($query->lazyById(self::CHUNK, 'consents.id', 'id')->chunk(self::CHUNK) as $chunk) {
            $texts = $this->texts(array_values(array_unique($chunk->map(static fn (NewsletterSubscriber $row): int => (int) $row->getAttribute('legal_document_version_id'))->all())));

            foreach ($chunk as $row) {
                $text = $texts[(int) $row->getAttribute('legal_document_version_id')] ?? null;
                $language = $text['locale'] ?? '';

                yield [
                    $row->recipient_key, 'subscribed', $this->moment($row->getRawOriginal('occurred_at')), $row->source, $text['label'] ?? '', $language,
                    $row->iys_sync_status, (string) $row->getAttribute('iys_reference'), $this->moment($row->getRawOriginal('iys_synced_at')),
                    $this->unsubscribe->url(self::CHANNEL, $row->recipient_key, $language === '' ? null : $language),
                ];
            }
        }
    }

    /**
     * The block list first, then current withdrawals that are not on it (an address given up is not blocked, but it is not a
     * permission either).
     *
     * @return Generator<int, list<string>>
     */
    private function suppressed(): Generator
    {
        $listed = [];

        foreach (DB::table('suppression_list')->where('channel', self::CHANNEL)->orderBy('id')->lazy(self::CHUNK) as $row) {
            if (str_starts_with((string) $row->address_key, ConsentProofPurger::MARKER_PREFIX)) {
                continue;
            }

            $listed[(string) $row->address_key] = true;

            yield [(string) $row->address_key, (string) $row->reason, $this->moment($row->created_at)];
        }

        foreach ($this->current('withdrawn')->lazyById(self::CHUNK, 'consents.id', 'id') as $row) {
            if (! isset($listed[$row->recipient_key])) {
                yield [$row->recipient_key, 'withdrawn', $this->moment($row->getRawOriginal('occurred_at'))];
            }
        }
    }

    /**
     * @return Builder<NewsletterSubscriber>
     */
    private function current(string $action): Builder
    {
        return NewsletterSubscriber::query()->select('consents.*')->tap(static function (Builder $query) use ($action): void {
            $query->getQuery()->where('consents.action', $action)->where('consents.recipient_key', 'not like', ConsentProofPurger::MARKER_PREFIX.'%');
        });
    }

    /**
     * @param  list<int>  $versionIds
     * @return Collection<int, array{label: string, locale: string}>
     */
    private function texts(array $versionIds): Collection
    {
        return DB::table('legal_document_versions as v')->join('legal_documents as d', 'd.id', '=', 'v.legal_document_id')->whereIn('v.id', $versionIds)
            ->get(['v.id', 'd.code_key', 'v.version_no', 'v.locale'])
            ->mapWithKeys(static fn (object $row): array => [(int) $row->id => ['label' => $row->code_key.' v'.$row->version_no, 'locale' => (string) $row->locale]]);
    }

    /**
     * ISO 8601 in UTC, which every e-mail tool reads without guessing the zone.
     */
    private function moment(mixed $stored): string
    {
        return $stored === null || $stored === '' ? '' : CarbonImmutable::parse((string) $stored, 'UTC')->format('Y-m-d\TH:i:s\Z');
    }
}

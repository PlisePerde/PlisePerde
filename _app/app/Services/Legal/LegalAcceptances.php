<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Data\Legal\FilledLegalDocument;
use App\Data\Legal\LegalOrderFacts;
use App\Exceptions\Checkout\LegalAcceptanceRequiredException;
use App\Jobs\ArchiveLegalCopy;
use App\Models\Order;
use App\Services\Localization\Locales;
use App\Services\Security\RequestDigest;
use Illuminate\Support\Facades\DB;

/**
 * The legal texts a customer must accept at checkout. Each published version that requires acceptance is stored with
 * the order together with the SHA-256 of the HTML copy filled with the order's own data, which is stored unchanged with a PDF made from it (SCO-13, YSL-16, YSL-20). A document with
 * no published version cannot be accepted and is skipped; going live checks that the required ones are published.
 */
final readonly class LegalAcceptances
{
    public function __construct(private LegalDocumentFiller $filler, private StoredOrderFacts $stored) {}

    /**
     * Every document that needs acceptance in the order's language, filled with the given facts. The payment page and the stored
     * copy are both made here (MSF-02).
     *
     * @return list<FilledLegalDocument>
     */
    public function filled(LegalOrderFacts $facts): array
    {
        $documents = [];

        foreach ($this->required($facts->locale) as $doc) {
            $title = (string) __('store.legal.documents.'.$doc['code'], [], $facts->locale);
            $body = (string) DB::table('legal_document_versions')->where('id', $doc['version_id'])->value('body');
            $text = $this->filler->fillFacts($body, $facts);
            $documents[] = new FilledLegalDocument($doc['code'], $doc['version_id'], $title, $this->filler->paragraphs($text), $this->filler->html($title, $text, $facts->locale));
        }

        return $documents;
    }

    /**
     * What the customer saw: the versions and every filled word, under the "number comes with the order" label, so the preview and
     * the placed order are comparable. Any change of version, price, line, address, payment or date gives another value.
     */
    public function fingerprint(LegalOrderFacts $facts): string
    {
        return $this->digest($this->filled($facts->numbered($this->pendingNumber($facts->locale))));
    }

    /**
     * The facts of an order that does not exist yet carry this text instead of a number.
     */
    public function pendingNumber(string $locale): string
    {
        return (string) __('legal_copy.pending_number', [], $locale);
    }

    /**
     * @param  list<FilledLegalDocument>  $documents
     */
    public function digest(array $documents): string
    {
        return hash('sha256', implode("\n", array_map(static fn (FilledLegalDocument $document): string => $document->versionId.':'.hash('sha256', $document->html), $documents)));
    }

    /**
     * @return array<int, array{code: string, version_id: int}> published documents that need acceptance in this language
     */
    public function required(string $locale): array
    {
        $rows = DB::table('legal_documents as d')
            ->join('legal_document_versions as v', 'v.legal_document_id', '=', 'd.id')
            ->where('d.requires_order_acceptance', true)->where('v.locale', $locale)->where('v.status', 'published')
            ->orderBy('d.id')->get(['d.code_key', 'v.id']);

        return $rows->map(static fn (object $row): array => ['code' => (string) $row->code_key, 'version_id' => (int) $row->id])->values()->all();
    }

    /**
     * The documents that need acceptance but have no published, lawyer-approved text in this language. Orders are not taken in a
     * language while any is listed (YSL-09, Q-83 recommended default: no machine-translated or unapproved contract is ever shown).
     *
     * @return list<string> document codes
     */
    public function missing(string $locale): array
    {
        $published = DB::table('legal_document_versions')->where('locale', $locale)->where('status', 'published')->pluck('legal_document_id');

        $codes = DB::table('legal_documents')->where('requires_order_acceptance', true)->whereNotIn('id', $published)->orderBy('id')->pluck('code_key')->all();

        return array_values(array_map(static fn (mixed $code): string => (string) $code, $codes));
    }

    public function hasDocumentsToAccept(): bool
    {
        return DB::table('legal_documents')->where('requires_order_acceptance', true)->exists();
    }

    public function isOpenIn(string $locale): bool
    {
        return $this->missing($locale) === [];
    }

    /**
     * T2-MP-006: the active languages whose contract texts are not approved yet, so the panel can say why orders (and the
     * membership and consent boxes, which never show text-less consent) are closed there. Empty when no document needs acceptance.
     *
     * @return list<string> language codes
     */
    public function closedLocales(): array
    {
        if (! $this->hasDocumentsToAccept()) {
            return [];
        }

        return array_values(array_filter(app(Locales::class)->codes(), fn (string $code): bool => ! $this->isOpenIn($code)));
    }

    /**
     * Stores the acceptances inside the checkout transaction. When the customer's own checkout passes the fingerprint of the texts
     * it showed, the texts filled from the stored order must match it, or nothing is placed.
     *
     * @param  list<string>  $acceptedCodes  document codes the customer ticked
     *
     * @throws LegalAcceptanceRequiredException
     */
    public function record(Order $order, array $acceptedCodes, ?string $ip, ?string $userAgent = null, ?string $shownFingerprint = null): void
    {
        $facts = $this->stored->read($order);
        $documents = $this->filled($facts);
        $missing = array_values(array_filter($documents, static fn (FilledLegalDocument $document): bool => ! in_array($document->code, $acceptedCodes, true)));

        if ($missing !== []) {
            throw LegalAcceptanceRequiredException::for(array_map(static fn (FilledLegalDocument $document): string => $document->code, $missing));
        }

        if ($shownFingerprint !== null && $documents !== [] && ! hash_equals($this->fingerprint($facts), $shownFingerprint)) {
            throw LegalAcceptanceRequiredException::textChanged();
        }

        foreach ($documents as $document) {
            $id = DB::table('order_legal_acceptances')->insertGetId([
                'order_id' => $order->id,
                'legal_document_version_id' => $document->versionId,
                'rendered_hash' => hash('sha256', $document->html),
                'rendered_html' => $document->html,
                'accepted_at' => now(),
                'accepted_ip_hash' => app(RequestDigest::class)->ip($ip),
                'accepted_user_agent_hash' => app(RequestDigest::class)->userAgent($userAgent),
            ]);

            ArchiveLegalCopy::dispatch($id)->afterCommit();
        }
    }
}

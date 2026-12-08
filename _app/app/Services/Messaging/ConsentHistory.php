<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use Illuminate\Support\Facades\DB;

/**
 * Every permission record of one address, oldest first, with the version of the text that was shown: the proof of what was
 * agreed to, when and through which channel (IYS-09). The hashed network address of the visitor is never read.
 */
final class ConsentHistory
{
    /**
     * @return list<array{occurred_at: string, channel: string, purpose: string, action: string, source: string, document: string|null, version: string|null, iys_status: string, iys_reference: string|null, evidence_sha256: string|null}>
     */
    public function of(string $recipientKey): array
    {
        return array_values(DB::table('consents as c')
            ->leftJoin('legal_document_versions as v', 'v.id', '=', 'c.legal_document_version_id')
            ->leftJoin('legal_documents as d', 'd.id', '=', 'v.legal_document_id')
            ->where('c.recipient_key', $recipientKey)
            ->orderBy('c.occurred_at')->orderBy('c.id')
            ->get(['c.occurred_at', 'c.channel', 'c.purpose', 'c.action', 'c.source', 'd.code_key', 'v.version_no', 'v.locale', 'c.iys_sync_status', 'c.iys_reference', 'c.evidence_sha256'])
            ->map(static fn (object $row): array => [
                'occurred_at' => (string) $row->occurred_at,
                'channel' => (string) $row->channel,
                'purpose' => (string) $row->purpose,
                'action' => (string) $row->action,
                'source' => (string) $row->source,
                'document' => $row->code_key === null ? null : (string) $row->code_key,
                'version' => $row->version_no === null ? null : $row->version_no.' ('.$row->locale.')',
                'iys_status' => (string) $row->iys_sync_status,
                'iys_reference' => $row->iys_reference === null ? null : (string) $row->iys_reference,
                'evidence_sha256' => $row->evidence_sha256 === null ? null : (string) $row->evidence_sha256,
            ])->all());
    }
}

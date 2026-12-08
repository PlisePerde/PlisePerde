<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Services\Content\RichText;
use App\Services\Legal\LegalPlaceholders;
use App\Services\Legal\SellerPlaceholders;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The published marketing-consent text of a language (IYS-07). Without a published, approved text no permission is
 * collected anywhere, so a consent row always points at the exact wording the person saw.
 */
final class ConsentTexts
{
    public const string DOCUMENT = 'marketing_consent_text';

    public function current(string $locale): ?int
    {
        $id = $this->published($locale)->value('v.id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The words of the published permission text, shown next to the box the person ticks.
     */
    public function body(string $locale): ?string
    {
        $body = $this->published($locale)->value('v.body');

        // The words name the sender through the seller placeholders, filled from the settings (IYS-07).
        return is_string($body) && trim($body) !== '' ? RichText::plain(LegalPlaceholders::substitute($body, app(SellerPlaceholders::class)->values())) : null;
    }

    private function published(string $locale): Builder
    {
        return DB::table('legal_document_versions as v')
            ->join('legal_documents as d', 'd.id', '=', 'v.legal_document_id')
            ->where('d.code_key', self::DOCUMENT)->where('v.locale', $locale)->where('v.status', 'published')
            ->orderByDesc('v.id');
    }
}

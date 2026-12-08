<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * The copy of one version the lawyer reads before approving it (content-media.md, legal approval flow): the seller details are
 * filled from the settings, order fields stay as placeholders, and the heading says which version and state it is.
 */
final readonly class LegalReviewPdf
{
    public function __construct(private LegalDocumentFiller $filler, private SellerPlaceholders $seller) {}

    public function html(LegalDocument $document, LegalDocumentVersion $version): string
    {
        $title = __('store.legal.documents.'.$document->code_key, [], $version->locale)
            .' · '.__('legal_review.version', ['number' => $version->version_no, 'status' => (string) __('admin.legal.statuses.'.$version->status, [], 'tr')], 'tr');

        return $this->filler->html($title, LegalPlaceholders::substitute($version->body, $this->seller->values() + LegalPlaceholders::orderNotes($version->locale), false), $version->locale);
    }

    public function output(LegalDocument $document, LegalDocumentVersion $version): string
    {
        return Pdf::loadHTML($this->html($document, $version))->setPaper('a4')->output();
    }

    public function fileName(LegalDocument $document, LegalDocumentVersion $version): string
    {
        return str_replace('_', '-', $document->code_key).'-'.$version->locale.'-v'.$version->version_no.'.pdf';
    }
}

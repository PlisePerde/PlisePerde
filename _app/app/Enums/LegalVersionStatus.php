<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * Life cycle of one language version of a legal text (`legal_document_versions.status`, legal-pages.md §2).
 */
enum LegalVersionStatus: string
{
    use ListsValues;

    case Draft = 'draft';
    case InLegalReview = 'in_legal_review';
    case Approved = 'approved';
    case Published = 'published';
    case Retired = 'retired';
}

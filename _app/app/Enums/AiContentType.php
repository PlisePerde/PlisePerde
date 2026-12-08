<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What the AI content screen can write (ICR-57). A type either rewrites a text of an existing record or creates a new draft.
 */
enum AiContentType: string
{
    case ProductDescription = 'product_description';
    case CategoryText = 'category_text';
    case Faq = 'faq';
    case Guide = 'guide';
    case BlogDraft = 'blog_draft';
    case LegalDraft = 'legal_draft';
    case AltText = 'alt_text';

    /**
     * Types that point at an existing record.
     */
    public function needsTarget(): bool
    {
        return in_array($this, [self::ProductDescription, self::CategoryText, self::LegalDraft, self::AltText], true);
    }

    /**
     * Types whose result becomes a new titled draft, so the editor must give a topic.
     */
    public function needsTopic(): bool
    {
        return in_array($this, [self::Faq, self::Guide, self::BlogDraft], true);
    }
}

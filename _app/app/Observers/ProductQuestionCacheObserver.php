<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\ProductQuestionStatus;
use App\Models\ProductQuestion;
use App\Services\Cache\CacheVersions;

/**
 * Only a published question is part of a product page. A pending or rejected one (anybody can send a question) and a helpfulness
 * vote leave the stored pages alone, so a visitor cannot empty the page cache by asking or voting.
 */
final readonly class ProductQuestionCacheObserver
{
    private const array SHOWN_COLUMNS = ['status', 'question', 'answer', 'asker_display_name', 'product_id', 'locale'];

    public function __construct(private CacheVersions $versions) {}

    public function saved(ProductQuestion $question): void
    {
        if (! $question->wasRecentlyCreated && ! $question->wasChanged(self::SHOWN_COLUMNS)) {
            return;
        }

        if ($this->isOrWasPublished($question)) {
            $this->versions->bumpAfterCommit(CacheVersions::PAGE);
        }
    }

    public function deleted(ProductQuestion $question): void
    {
        if ($this->isOrWasPublished($question)) {
            $this->versions->bumpAfterCommit(CacheVersions::PAGE);
        }
    }

    private function isOrWasPublished(ProductQuestion $question): bool
    {
        $previous = $question->getPrevious()['status'] ?? null;

        return $question->status === ProductQuestionStatus::Published || $previous === ProductQuestionStatus::Published->value;
    }
}

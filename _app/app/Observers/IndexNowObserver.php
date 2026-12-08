<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\PublicationStatus;
use App\Services\Seo\IndexNow;
use Illuminate\Database\Eloquent\Model;

/**
 * A product, category, page or post that is published, withdrawn, archived or deleted changes what search engines should see
 * (SR-21). Content changes of a published item are found by `ContentFreshnessTracker`, which also queues the address.
 */
final readonly class IndexNowObserver
{
    public function __construct(private IndexNow $indexNow) {}

    public function saved(Model $model): void
    {
        if ($model->wasChanged('status') || ($model->wasRecentlyCreated && $model->getAttribute('status') === PublicationStatus::Published)) {
            $this->indexNow->queueModel($model);
        }
    }

    /**
     * Before the row goes: its addresses (slugs) are removed with it. The queue sends them after the delete, when they answer 404 or 410.
     */
    public function deleting(Model $model): void
    {
        $this->indexNow->queueModel($model);
    }
}

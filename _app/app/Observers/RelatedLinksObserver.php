<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\RelatedLinkType;
use App\Services\Content\RelatedLinks\RelatedLinkSets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Removes the related links of a deleted page, product, category or post, both the ones it has and the ones that point to it (ADR-0789).
 * The ids are polymorphic, so no foreign key does it. A withdrawn or draft target needs nothing: it stops resolving on its own.
 */
final readonly class RelatedLinksObserver
{
    public function deleted(Model $model): void
    {
        $type = RelatedLinkType::forModel($model)?->value;

        // A host whose schema change has not run yet has no tables to clean (the sets service answers that).
        if ($type === null || ! app(RelatedLinkSets::class)->available()) {
            return;
        }

        $id = (int) $model->getKey();
        DB::table('related_links')->where(static fn ($query) => $query->where(['source_type' => $type, 'source_id' => $id]))->orWhere(static fn ($query) => $query->where(['target_type' => $type, 'target_id' => $id]))->delete();
        DB::table('related_link_modes')->where(['source_type' => $type, 'source_id' => $id])->delete();
    }
}

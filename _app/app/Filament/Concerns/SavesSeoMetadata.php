<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Filament\Support\RecordMemo;
use App\Services\Seo\SeoMetadataStore;
use App\ValueObjects\SeoTarget;

/**
 * Edit page behaviour for hosts that embed `SeoSection`: after the record itself is saved, the SEO tabs are written to
 * `seo_metadata`, and the related-links tabs (`RelatedLinksSection`) are written the same way. The state is read raw because its fields
 * are never part of the record's own data.
 */
trait SavesSeoMetadata
{
    use SavesRelatedLinks;

    protected function persistSeoMetadata(): void
    {
        /** @var array<string, mixed> $state */
        $state = $this->form->getRawState();

        app(SeoMetadataStore::class)->save(SeoTarget::of($this->getRecord()), (array) ($state['seo'] ?? []));
        $this->persistRelatedLinks($state);
        app(RecordMemo::class)->forget($this->getRecord());
    }
}

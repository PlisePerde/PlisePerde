<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\ServiceOfferingKey;
use App\Exceptions\Content\PageException;
use App\Models\Page;
use App\Models\ServiceOffering;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the service row of a service page next to its CMS page (spec 082): which service it is about and its place on the hub. The
 * page text, address and status are saved by PageEditor; this only checks the key, which belongs to one page at a time.
 */
final readonly class ServiceOfferingEditor
{
    public function __construct(private PageEditor $pages) {}

    /**
     * Saves a service offering page and its row in one transaction; a new page is always a service offering page, never a second hub.
     *
     * @param  array<string, mixed>  $data  the page form data and `offering` (see `sync`)
     *
     * @throws PageException
     */
    public function save(?Page $page, array $data, User $actor, ?string $seen = null): Page
    {
        return DB::transaction(function () use ($page, $data, $actor, $seen): Page {
            $saved = $this->pages->save($page, $page instanceof Page ? $data : [...$data, 'kind' => Page::KIND_SERVICE_OFFERING], $actor, $seen);

            if ($saved->kind === Page::KIND_SERVICE_OFFERING) {
                $this->sync($saved, (array) ($data['offering'] ?? []));
            }

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data  offering_key, sort_order
     *
     * @throws PageException
     */
    public function sync(Page $page, array $data): ServiceOffering
    {
        if ($page->kind !== Page::KIND_SERVICE_OFFERING) {
            throw new \InvalidArgumentException('Only a service offering page has a service offering row.');
        }

        $key = ServiceOfferingKey::tryFrom((string) ($data['offering_key'] ?? ''));

        if ($key === null) {
            throw PageException::serviceOffering('offering_key');
        }

        if (ServiceOffering::query()->where('offering_key', $key->value)->where('page_id', '!=', $page->id)->exists()) {
            throw PageException::serviceOffering('offering_taken');
        }

        return ServiceOffering::query()->updateOrCreate(['page_id' => $page->id], ['offering_key' => $key, 'sort_order' => max(0, (int) ($data['sort_order'] ?? 0))]);
    }
}

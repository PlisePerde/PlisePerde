<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\PageException;
use App\Models\Mounting;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the mounting row of a mounting page next to its CMS page (spec 084): its place among the mounting types on the hub. The
 * page text, address and status are saved by PageEditor.
 */
final readonly class MountingEditor
{
    public function __construct(private PageEditor $pages) {}

    /**
     * Saves a mounting page and its row in one transaction; a new page is always a mounting page, never a second hub.
     *
     * @param  array<string, mixed>  $data  the page form data and `mounting` (see `sync`)
     *
     * @throws PageException
     */
    public function save(?Page $page, array $data, User $actor, ?string $seen = null): Page
    {
        return DB::transaction(function () use ($page, $data, $actor, $seen): Page {
            $saved = $this->pages->save($page, $page instanceof Page ? $data : [...$data, 'kind' => Page::KIND_MOUNTING], $actor, $seen);

            if ($saved->kind === Page::KIND_MOUNTING) {
                $this->sync($saved, (array) ($data['mounting'] ?? []));
            }

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data  sort_order
     *
     * @throws PageException
     */
    public function sync(Page $page, array $data): Mounting
    {
        if ($page->kind !== Page::KIND_MOUNTING) {
            throw new \InvalidArgumentException('Only a mounting page has a mounting row.');
        }

        return Mounting::query()->updateOrCreate(['page_id' => $page->id], ['sort_order' => max(0, (int) ($data['sort_order'] ?? 0))]);
    }
}

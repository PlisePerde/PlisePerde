<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\UsageAreaGroup;
use App\Exceptions\Content\PageException;
use App\Models\Page;
use App\Models\UsageArea;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the usage area row of a usage area page next to its CMS page (spec 081): the group it is listed under and its place
 * inside that group. The page text, address and status are saved by PageEditor; this only checks the group.
 */
final readonly class UsageAreaEditor
{
    public function __construct(private PageEditor $pages) {}

    /**
     * Saves a usage area page and its row in one transaction; a new page is always a usage area page, never a second hub.
     *
     * @param  array<string, mixed>  $data  the page form data and `usage` (see `sync`)
     *
     * @throws PageException
     */
    public function save(?Page $page, array $data, User $actor, ?string $seen = null): Page
    {
        return DB::transaction(function () use ($page, $data, $actor, $seen): Page {
            $saved = $this->pages->save($page, $page instanceof Page ? $data : [...$data, 'kind' => Page::KIND_USAGE_AREA], $actor, $seen);

            if ($saved->kind === Page::KIND_USAGE_AREA) {
                $this->sync($saved, (array) ($data['usage'] ?? []));
            }

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data  group_key, sort_order
     *
     * @throws PageException
     */
    public function sync(Page $page, array $data): UsageArea
    {
        if ($page->kind !== Page::KIND_USAGE_AREA) {
            throw new \InvalidArgumentException('Only a usage area page has a usage area row.');
        }

        $group = UsageAreaGroup::tryFrom((string) ($data['group_key'] ?? ''));

        if ($group === null) {
            throw PageException::usageArea('usage_group');
        }

        return UsageArea::query()->updateOrCreate(['page_id' => $page->id], ['group_key' => $group, 'sort_order' => max(0, (int) ($data['sort_order'] ?? 0))]);
    }
}

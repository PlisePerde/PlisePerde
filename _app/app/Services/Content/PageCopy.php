<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\PageException;
use App\Models\Page;
use App\Models\User;

/**
 * A page copied as a draft (BU-05): same texts and blocks, a title that says it is a copy, no language marked ready and an
 * address of its own made from that title.
 */
final readonly class PageCopy
{
    private const int TITLE_LENGTH = 200;

    public function __construct(private PageEditor $pages) {}

    /**
     * @param  array<string, mixed>  $state  the page as its edit form reads it
     *
     * @throws PageException
     */
    public function draftOf(Page $source, array $state, User $actor): Page
    {
        $translations = array_map(static fn (array $row): array => trim((string) ($row['title'] ?? '')) === '' ? $row : array_merge($row, [
            'title' => mb_substr($row['title'].' '.__('order_ops.content.copy_suffix'), 0, self::TITLE_LENGTH), 'slug' => '', 'is_ready' => false,
        ]), array_filter((array) ($state['translations'] ?? []), is_array(...)));

        return $this->pages->save(null, ['kind' => $source->getAttribute('kind'), 'status' => 'draft', 'template_key' => $source->getAttribute('template_key'), 'translations' => $translations], $actor);
    }
}

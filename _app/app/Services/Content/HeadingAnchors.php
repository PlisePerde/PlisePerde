<?php

declare(strict_types=1);

namespace App\Services\Content;

use Illuminate\Support\Str;

/**
 * The anchors of an article's headings: one id per heading block, unique within the article. The article view puts
 * the ids on the headings and the table of contents lists the same rows, so the list is part of the page the server
 * sends and nothing shifts when scripts load.
 */
final class HeadingAnchors
{
    private const string FALLBACK = 'section';

    /**
     * @param  array<int|string, mixed>  $blocks
     * @return list<array{id: string, label: string, level: int}>
     */
    public static function of(array $blocks): array
    {
        $anchors = [];
        $taken = [];

        foreach ($blocks as $block) {
            if (! is_array($block) || ($block['type'] ?? null) !== 'heading') {
                continue;
            }

            $label = trim((string) ($block['text'] ?? ''));
            $base = Str::slug($label) ?: self::FALLBACK;
            $id = $base;

            for ($count = 2; in_array($id, $taken, true); $count++) {
                $id = $base.'-'.$count;
            }

            $taken[] = $id;
            $anchors[] = ['id' => $id, 'label' => $label, 'level' => (int) ($block['level'] ?? 2) === 3 ? 3 : 2];
        }

        return $anchors;
    }
}

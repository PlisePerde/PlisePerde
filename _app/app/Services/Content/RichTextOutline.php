<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * Editor text read as a guide under a section heading of its own (spec 096, G2, the category lower text): every heading moves
 * one level down, so the text's own second-level headings sit under the section's, and each of them gets an anchor in the
 * language of the page. The contents list and the reading time come from the same text.
 */
final class RichTextOutline
{
    /**
     * @return array{html: string, anchors: list<array{id: string, label: string, level: int}>, minutes: int}
     */
    public static function of(?string $value): array
    {
        $html = RichText::clean($value);
        $anchors = [];
        $taken = [];

        $html = (string) preg_replace_callback(
            '~<(h[234])>(.*?)</\1>~isu',
            static function (array $match) use (&$anchors, &$taken): string {
                $level = (int) substr($match[1], 1);
                $tag = 'h'.min(4, $level + 1);

                if ($level !== 2) {
                    return '<'.$tag.'>'.$match[2].'</'.$tag.'>';
                }

                $label = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $base = HeadingAnchors::slug($label);
                $id = $base;

                for ($count = 2; in_array($id, $taken, true); $count++) {
                    $id = $base.'-'.$count;
                }

                $taken[] = $id;
                $anchors[] = ['id' => $id, 'label' => $label, 'level' => 2];

                return '<'.$tag.' id="'.e($id).'">'.$match[2].'</'.$tag.'>';
            },
            $html,
        );

        return ['html' => $html, 'anchors' => $anchors, 'minutes' => ReadingTime::minutes([['text' => $value ?? '']])];
    }
}

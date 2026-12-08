<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

/**
 * The parts of a `sections` mirror (resources/views/mirror/sections.blade.php): a heading, an optional paragraph and a list. A part
 * with neither a paragraph nor a list line is left out, so a setting that is empty never leaves a bare heading.
 *
 * @phpstan-type Section array{heading: string|null, text: string|null, items: list<string>}
 */
final class SectionList
{
    /**
     * @param  list<array{0: string|null, 1: string|null, 2: array<string>}>  $parts  heading, paragraph, list lines
     * @return list<Section>
     */
    public static function of(array $parts): array
    {
        $sections = [];

        foreach ($parts as [$heading, $text, $items]) {
            $text = $text === null || trim($text) === '' ? null : trim($text);
            $items = array_values(array_filter(array_map(trim(...), $items), static fn (string $line): bool => $line !== ''));

            if ($text !== null || $items !== []) {
                $sections[] = ['heading' => $heading, 'text' => $text, 'items' => $items];
            }
        }

        return $sections;
    }
}

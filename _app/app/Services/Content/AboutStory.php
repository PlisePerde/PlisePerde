<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * Reads the About page's own blocks as its parts (ADR-0854), so the editor keeps every word and picture in the page screen:
 *
 * - a picture before the first heading is the opening picture,
 * - each main heading opens a chapter; the first picture in it is the chapter's picture,
 * - picture-and-text blocks are the steps; chapters before them tell the story, the ones after them stand beside the data plate,
 * - a picture that closes the page is the picture of the visit band.
 *
 * Any other block stays in the chapter it was written in.
 */
final class AboutStory
{
    /**
     * @param  list<array<string, mixed>>  $blocks  blocks with their pictures filled in (ContentBlockData)
     * @return array{opening: array<string, mixed>|null, chapters: list<array<string, mixed>>, steps: list<array<string, mixed>>, proof: list<array<string, mixed>>, closing: array<string, mixed>|null}
     */
    public static function of(array $blocks): array
    {
        $blocks = array_values(array_filter($blocks, static fn (array $block): bool => ! in_array($block['type'], ['image', 'image_text'], true) || ($block['image'] ?? null) !== null));
        $closing = count($blocks) > 1 && $blocks[count($blocks) - 1]['type'] === 'image' ? array_pop($blocks) : null;
        $opening = null;
        $steps = [];
        /** @var list<array{title: string|null, picture: array<string, mixed>|null, blocks: list<array<string, mixed>>, proof: bool}> $parts */
        $parts = [];
        $open = false;

        foreach ($blocks as $block) {
            if ($block['type'] === 'image_text') {
                $steps[] = $block;
                $open = false;

                continue;
            }

            if ($block['type'] === 'heading' && (int) ($block['level'] ?? 2) === 2) {
                $parts[] = ['title' => (string) $block['text'], 'picture' => null, 'blocks' => [], 'proof' => $steps !== []];
                $open = true;

                continue;
            }

            if ($block['type'] === 'image' && $opening === null && $parts === [] && $steps === []) {
                $opening = $block;

                continue;
            }

            $part = $open ? array_pop($parts) : null;
            $part ??= ['title' => null, 'picture' => null, 'blocks' => [], 'proof' => $steps !== []];
            $open = true;

            if ($block['type'] === 'image' && $part['picture'] === null) {
                $part['picture'] = $block;
            } else {
                $part['blocks'][] = $block;
            }

            $parts[] = $part;
        }

        $chapters = static fn (bool $proof): array => array_values(array_map(
            static fn (array $part): array => ['title' => $part['title'], 'picture' => $part['picture'], 'blocks' => $part['blocks']],
            array_filter($parts, static fn (array $part): bool => $part['proof'] === $proof),
        ));

        return ['opening' => $opening, 'chapters' => $chapters(false), 'steps' => $steps, 'proof' => $chapters(true), 'closing' => $closing];
    }
}

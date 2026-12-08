<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * Puts the links of the home page blocks (slide buttons, tile addresses, the button of the closing call to action) into their canonical stored
 * form when the document is saved (URL-68): the right language prefix, a trailing slash, the current address of moved content.
 * Addresses to other sites are left as typed.
 */
final readonly class HomeBlockLinks
{
    public function __construct(private InternalLinks $links) {}

    /**
     * @param  array{v: int, blocks: list<array<string, mixed>>}  $document
     * @return array{v: int, blocks: list<array<string, mixed>>}
     */
    public function canonical(array $document, string $locale): array
    {
        $document['blocks'] = array_map(fn (array $block): array => match ($block['type'] ?? null) {
            'tiles' => ['items' => array_map(fn (array $item): array => $this->link($item, 'url', $locale), array_values((array) ($block['items'] ?? [])))] + $block,
            'cta' => $this->link($block, 'button_url', $locale),
            HomeSliderBlock::TYPE => ['slides' => array_map(fn (array $slide): array => $this->slide($slide, $locale), array_values((array) ($block['slides'] ?? [])))] + $block,
            default => $block,
        }, $document['blocks']);

        return $document;
    }

    /**
     * @param  array<string, mixed>  $slide
     * @return array<string, mixed>
     */
    private function slide(array $slide, string $locale): array
    {
        foreach (HomeSliderBlock::BUTTONS as $button) {
            $slide = $this->link($slide, $button.'_url', $locale);
        }

        return $slide;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function link(array $row, string $key, string $locale): array
    {
        if (is_string($row[$key] ?? null)) {
            $row[$key] = LinkTarget::normalise($this->links->canonical($row[$key], $locale));
        }

        return $row;
    }
}

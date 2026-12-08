<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * The items of the running strip as the storefront draws them (spec 070). An item whose promise cannot be filled from the
 * settings is left out.
 */
final readonly class HomeTicker
{
    public function __construct(private FreeShippingToken $freeShipping) {}

    /**
     * @param  array<array-key, mixed>  $items  stored items of a ticker block
     * @return list<array{icon: string, title: string, text: string}>
     */
    public function items(array $items, string $locale): array
    {
        $drawn = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = $this->freeShipping->fill((string) ($item['title'] ?? ''), $locale);
            $text = $this->freeShipping->fill((string) ($item['text'] ?? ''), $locale);

            if ($title !== null && $text !== null && $title !== '') {
                $drawn[] = ['icon' => (string) ($item['icon'] ?? 'tag'), 'title' => $title, 'text' => $text];
            }
        }

        return $drawn;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Models\Media;
use App\Services\Media\ResponsiveImages;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;

/**
 * Fills the blocks that read live data before a page is drawn: the contact card from the settings (ICR-10) and the picture of an
 * image-and-text block with its alt text in the page language. A picture in the bin or still without conversions is left out.
 */
final readonly class ContentBlockData
{
    public function __construct(private ContactSettings $contact, private GeneralSettings $general, private ResponsiveImages $images) {}

    /**
     * @param  array<int, mixed>  $blocks
     * @return list<array<string, mixed>>
     */
    public function fill(array $blocks, string $locale): array
    {
        $blocks = array_values(array_filter($blocks, is_array(...)));
        $media = Media::query()->notTrashed()->whereKey(RichBlocks::mediaIds($blocks))->get()->keyBy('id');

        return array_map(fn (array $block): array => match ($block['type'] ?? null) {
            'contact' => $block + $this->contactCard(),
            'image' => $block + $this->picture($media->get((int) ($block['media_id'] ?? 0)), (string) ($block['caption'] ?? ''), $locale),
            'image_text' => $block + $this->picture($media->get((int) ($block['media_id'] ?? 0)), (string) ($block['title'] ?? ''), $locale),
            default => $block,
        }, $blocks);
    }

    /**
     * The tiles with their pictures ready to draw.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public function tiles(array $items): array
    {
        $ids = array_filter(array_column($items, 'media_id'));
        $media = $ids === [] ? collect() : Media::query()->whereIn('id', $ids)->whereNull('trashed_at')->get()->keyBy('id');

        return array_map(fn (array $item): array => $item + ['image' => $this->images->for($media->get((int) ($item['media_id'] ?? 0)))], $items);
    }

    /**
     * @return array{brand: string, phone: string, phone_e164: string, email: string, address: string}
     */
    public function contactCard(): array
    {
        $address = array_filter([
            $this->contact->address_street, $this->contact->address_neighbourhood,
            trim($this->contact->address_postal_code.' '.$this->contact->address_district), $this->contact->address_city,
        ], static fn (string $part): bool => trim($part) !== '');

        return ['brand' => $this->general->brand_name, 'phone' => $this->contact->phone_display, 'phone_e164' => $this->contact->phone_e164, 'email' => $this->contact->email, 'address' => implode(', ', $address)];
    }

    /**
     * @return array{image: ?ResponsiveImage, alt: string}
     */
    private function picture(?Media $media, string $title, string $locale): array
    {
        return ['image' => $this->images->for($media), 'alt' => $media?->localizedText('alt', $locale) ?? $title];
    }
}

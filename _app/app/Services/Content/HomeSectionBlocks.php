<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * The home page sections that have their own items or button: the ordering steps, the reasons to buy here, the store reviews
 * and the closing call to action (admin-home-page.md, A-01).
 */
final class HomeSectionBlocks
{
    /** Heroicon names a "features" item may show. */
    public const array ICONS = ['squares-2x2', 'tag', 'shield-check', 'chat-bubble-left-right', 'truck', 'clock', 'sparkles', 'wrench-screwdriver', 'swatch', 'arrows-pointing-out'];

    public const int MAX_STEPS = 6;

    public const int MAX_TILES = 12;

    public const int MAX_FEATURES = 8;

    public const int MAX_TICKER = 8;

    public const int MAX_REVIEWS = 6;

    public const int DEFAULT_REVIEWS = 3;

    public const int MAX_PHOTOS = 12;

    public const int DEFAULT_PHOTOS = 8;

    public const int MAX_ITEM_TITLE = 120;

    public const int MAX_ITEM_TEXT = 500;

    public const int MAX_CTA_TITLE = 200;

    public const int MAX_SHORT_LABEL = 60;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function steps(array $data): ?array
    {
        $items = self::items($data['items'] ?? null, self::MAX_STEPS);

        return $items === [] ? null : ['type' => 'steps'] + self::heading($data) + ['items' => $items];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function features(array $data): ?array
    {
        $items = self::items($data['items'] ?? null, self::MAX_FEATURES, withIcon: true);

        return $items === [] ? null : ['type' => 'features'] + self::heading($data) + ['items' => $items];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function ticker(array $data): ?array
    {
        $items = self::items($data['items'] ?? null, self::MAX_TICKER, withIcon: true);

        return $items === [] ? null : ['type' => 'ticker', 'items' => $items];
    }

    /**
     * A tile needs words and a safe address; its picture is optional.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function tiles(array $data): ?array
    {
        $items = [];

        foreach (is_array($data['items'] ?? null) ? $data['items'] : [] as $row) {
            if (! is_array($row) || count($items) >= self::MAX_TILES) {
                continue;
            }

            $label = self::plain($row['label'] ?? null, self::MAX_ITEM_TITLE);
            $url = LinkTarget::normalise(is_string($row['url'] ?? null) ? trim($row['url']) : '');

            if ($label === '' || ! LinkTarget::isValid($url)) {
                continue;
            }

            $media = $row['media_id'] ?? null;
            $items[] = (is_numeric($media) && (int) $media > 0 ? ['media_id' => (int) $media] : []) + ['label' => $label, 'url' => $url];
        }

        return $items === [] ? null : ['type' => 'tiles'] + self::heading($data) + ['items' => $items];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function storeReviews(array $data): array
    {
        $count = is_numeric($data['count'] ?? null) ? max(1, min(self::MAX_REVIEWS, (int) $data['count'])) : self::DEFAULT_REVIEWS;

        return ['type' => 'store_reviews'] + self::heading($data) + ['count' => $count];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function customerPhotos(array $data): array
    {
        $count = is_numeric($data['count'] ?? null) ? max(1, min(self::MAX_PHOTOS, (int) $data['count'])) : self::DEFAULT_PHOTOS;

        return ['type' => 'customer_photos'] + self::heading($data) + ['count' => $count];
    }

    /**
     * A button must say something and lead to a safe address; without both the band would be a dead end.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function callToAction(array $data): ?array
    {
        $title = self::plain($data['title'] ?? null, self::MAX_CTA_TITLE);
        $label = self::plain($data['button_label'] ?? null, self::MAX_SHORT_LABEL);
        $url = LinkTarget::normalise(is_string($data['button_url'] ?? null) ? trim($data['button_url']) : '');

        if ($title === '' || $label === '' || ! LinkTarget::isValid($url)) {
            return null;
        }

        $eyebrow = self::plain($data['eyebrow'] ?? null, self::MAX_SHORT_LABEL);

        return ['type' => 'cta', 'title' => $title] + ($eyebrow === '' ? [] : ['eyebrow' => $eyebrow]) + ['button_label' => $label, 'button_url' => $url];
    }

    /**
     * @return list<array{title: string, text: string, icon?: string}> an item without a title or a text is left out
     */
    private static function items(mixed $value, int $max, bool $withIcon = false): array
    {
        $items = [];

        foreach (is_array($value) ? $value : [] as $row) {
            $title = self::plain(is_array($row) ? ($row['title'] ?? null) : null, self::MAX_ITEM_TITLE);
            $text = self::plain(is_array($row) ? ($row['text'] ?? null) : null, self::MAX_ITEM_TEXT);

            if ($title === '' || $text === '' || count($items) >= $max) {
                continue;
            }

            $item = ['title' => $title, 'text' => $text];

            if ($withIcon) {
                $item['icon'] = in_array($row['icon'] ?? null, self::ICONS, true) ? (string) $row['icon'] : self::ICONS[0];
            }

            $items[] = $item;
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title?: string}
     */
    private static function heading(array $data): array
    {
        $title = self::plain($data['title'] ?? null, self::MAX_ITEM_TITLE);

        return $title === '' ? [] : ['title' => $title];
    }

    private static function plain(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(trim(strip_tags($value)), 0, $max) : '';
    }
}

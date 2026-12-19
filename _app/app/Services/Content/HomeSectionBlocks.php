<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * The home page sections that have their own items or button: the ordering steps, the reasons to buy here, the store reviews,
 * the gallery strip and the closing call to action (admin-home-page.md, A-01; admin-home-gallery.md).
 */
final class HomeSectionBlocks
{
    /** Heroicon names a "features" item may show. */
    public const array ICONS = ['squares-2x2', 'tag', 'shield-check', 'chat-bubble-left-right', 'truck', 'clock', 'sparkles', 'wrench-screwdriver', 'swatch', 'arrows-pointing-out'];

    public const int MAX_STEPS = 6;

    /** The brand's words in the about section: two short paragraphs. */
    public const int MAX_ABOUT_TEXT = 1600;

    public const int MAX_TILES = 12;

    public const int MAX_FEATURES = 8;

    public const int MAX_TICKER = 8;

    public const int MAX_REVIEWS = 6;

    public const int DEFAULT_REVIEWS = 3;

    public const int MAX_PHOTOS = 12;

    public const int DEFAULT_PHOTOS = 8;

    /**
     * The gallery section (spec 095): how many photos of each gallery group it takes, and how many an editor picks by hand. Fewer than
     * six photos leave the two-row strip too short for its band, so its columns would swell to a few oversized squares.
     */
    public const int MIN_GALLERY_PER_GROUP = 2;

    public const int MAX_GALLERY_PER_GROUP = 6;

    public const int DEFAULT_GALLERY_PER_GROUP = 3;

    public const int MIN_GALLERY_PHOTOS = 6;

    public const int MAX_GALLERY_PHOTOS = 18;

    public const int MAX_INTRO = 300;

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

        $productsTitle = self::plain($data['products_title'] ?? null, self::MAX_ITEM_TITLE);

        return ['type' => 'store_reviews'] + self::heading($data) + ($productsTitle === '' ? [] : ['products_title' => $productsTitle]) + ['count' => $count];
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
     * The gallery strip (spec 095): a heading and a sentence of its own or the gallery page's, the first photos of every gallery group,
     * or the photos the editor picked, in the picked order. A picked photo is a media id; whether it still belongs to a gallery group is
     * decided when the page is shown.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function gallery(array $data): array
    {
        $perGroup = is_numeric($data['per_group'] ?? null) ? max(self::MIN_GALLERY_PER_GROUP, min(self::MAX_GALLERY_PER_GROUP, (int) $data['per_group'])) : self::DEFAULT_GALLERY_PER_GROUP;
        $picked = array_values(array_unique(array_filter(array_map(
            static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0,
            is_array($data['media_ids'] ?? null) ? $data['media_ids'] : [],
        ), static fn (int $id): bool => $id > 0)));
        $intro = self::plain($data['intro'] ?? null, self::MAX_INTRO);

        return ['type' => 'gallery'] + self::heading($data) + ($intro === '' ? [] : ['intro' => $intro]) + ['per_group' => $perGroup]
            + ($picked === [] ? [] : ['media_ids' => array_slice($picked, 0, self::MAX_GALLERY_PHOTOS)]);
    }

    /**
     * The about section (ADR-0853): a heading, an optional subheading and the brand's own words in two short paragraphs; the facts beside them (founding year,
     * address, hours, telephone) are read from the settings when the page is built, so they are never written twice.
     *
     * @param  array<string, mixed>  $data
     * @return array{type: 'about', title: string, subtitle?: string, text: string}|null
     */
    public static function about(array $data): ?array
    {
        $title = self::plain($data['title'] ?? null, self::MAX_ITEM_TITLE);
        $text = trim(preg_replace('/\R{3,}/u', "\n\n", str_replace("\r", '', (string) ($data['text'] ?? ''))) ?? '');

        $subtitle = self::plain($data['subtitle'] ?? null, self::MAX_ITEM_TITLE);

        return $title === '' || $text === '' ? null : ['type' => 'about', 'title' => $title] + ($subtitle === '' ? [] : ['subtitle' => $subtitle]) + ['text' => mb_substr($text, 0, self::MAX_ABOUT_TEXT)];
    }

    /**
     * The article at the foot of the home page (spec 087 design.md, "Teknik Föy"): a heading of its own and the blocks of the shared
     * content editor, cleaned by the one rule of page content (PageBlocks). Without a heading or a block there is nothing to show.
     *
     * @param  array<string, mixed>  $data
     * @return array{type: string, title: string, blocks: list<array<string, mixed>>}|null
     */
    public static function article(array $data): ?array
    {
        $title = self::plain($data['title'] ?? null, self::MAX_ITEM_TITLE);
        $blocks = PageBlocks::document(is_array($data['blocks'] ?? null) ? $data['blocks'] : [])['blocks'];

        return $title === '' || $blocks === [] ? null : ['type' => 'article', 'title' => $title, 'blocks' => $blocks];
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

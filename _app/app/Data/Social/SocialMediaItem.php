<?php

declare(strict_types=1);

namespace App\Data\Social;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

/**
 * One post of a social feed in the normalized shape of docs/03-domain/content-media.md: a video is shown by its still image
 * and links to the post (ICR-65).
 */
final readonly class SocialMediaItem
{
    public const string IMAGE = 'image';

    public const string VIDEO = 'video';

    public const string CAROUSEL = 'carousel';

    public function __construct(
        public string $id,
        public string $type,
        public string $imageUrl,
        public string $permalink,
        public ?string $caption,
        public ?CarbonImmutable $publishedAt,
    ) {}

    /**
     * @return array{id: string, type: string, image_url: string, permalink: string, caption: ?string, published_at: ?string}
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'type' => $this->type, 'image_url' => $this->imageUrl, 'permalink' => $this->permalink, 'caption' => $this->caption, 'published_at' => $this->publishedAt?->toIso8601String()];
    }

    /**
     * Reads one cached row; a row that lacks a field or carries a link that is not https is dropped (null), so a damaged cache
     * entry or a hostile scheme (`javascript:`) never reaches the page.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): ?self
    {
        foreach (['id', 'type', 'image_url', 'permalink'] as $field) {
            if (! isset($row[$field]) || ! is_scalar($row[$field])) {
                return null;
            }
        }

        if (! str_starts_with((string) $row['image_url'], 'https://') || ! str_starts_with((string) $row['permalink'], 'https://')) {
            return null;
        }

        return new self((string) $row['id'], (string) $row['type'], (string) $row['image_url'], (string) $row['permalink'], isset($row['caption']) ? (string) $row['caption'] : null, self::parseDate($row['published_at'] ?? null));
    }

    /**
     * A damaged cache entry must not throw: an unreadable date simply means "no date".
     */
    private static function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (InvalidFormatException) {
            return null;
        }
    }
}

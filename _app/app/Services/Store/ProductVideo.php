<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The video of a product as the page, the mirror and the structured data show it (ADR-0797). A file of the shop's own wins over a
 * YouTube link; a link that is not a YouTube address of the configured hosts is never shown. YouTube plays from the privacy-enhanced
 * host and only after the visitor asks, so nothing of YouTube loads with the page except the cover picture.
 */
final readonly class ProductVideo
{
    private const string FILE_PATTERN = '/^products\/videos\/[A-Za-z0-9][A-Za-z0-9._-]{0,180}$/D';

    private const string ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/D';

    /**
     * @return array{kind: 'file', url: string, cover: null, watch: string}|array{kind: 'youtube', id: string, embed: string, cover: string, watch: string}|null
     */
    public function for(Product $product): ?array
    {
        $file = $product->video_file;

        if (is_string($file) && preg_match(self::FILE_PATTERN, $file) === 1) {
            $url = Storage::disk('public')->url($file);

            return ['kind' => 'file', 'url' => $url, 'cover' => null, 'watch' => url($url)];
        }

        $id = is_string($product->video_url) ? $this->youtubeId($product->video_url) : null;

        if ($id === null) {
            return null;
        }

        $embedHost = config()->string('uploads.product_video.embed_host');
        $coverHost = config()->string('uploads.product_video.cover_host');

        return [
            'kind' => 'youtube',
            'id' => $id,
            'embed' => "https://{$embedHost}/embed/{$id}?autoplay=1&rel=0&playsinline=1",
            'cover' => "https://{$coverHost}/vi/{$id}/hqdefault.jpg",
            'watch' => "https://www.youtube.com/watch?v={$id}",
        ];
    }

    /**
     * The how-to videos of a product (how to measure, how to install): YouTube videos with their cover, player and the day they were added.
     * A link that is not a YouTube address of the configured hosts is left out, so the page never shows an address it was not meant to.
     *
     * @return array<string, array{id: string, watch: string, embed: string, cover: string, added_at: CarbonImmutable|null}> key (`measure`, `install`) => the video, only for the links that are set
     */
    public function helpVideos(Product $product): array
    {
        $videos = [];
        $embedHost = config()->string('uploads.product_video.embed_host');
        $coverHost = config()->string('uploads.product_video.cover_host');

        foreach (['measure' => [$product->measure_video_url, $product->measure_video_added_at], 'install' => [$product->install_video_url, $product->install_video_added_at]] as $key => [$address, $addedAt]) {
            $id = is_string($address) ? $this->youtubeId($address) : null;

            if ($id !== null) {
                $videos[$key] = ['id' => $id, 'watch' => "https://www.youtube.com/watch?v={$id}", 'embed' => "https://{$embedHost}/embed/{$id}", 'cover' => "https://{$coverHost}/vi/{$id}/hqdefault.jpg", 'added_at' => $addedAt];
            }
        }

        return $videos;
    }

    /**
     * @return array<string, string> key => watch address of the how-to videos that are set
     */
    public function helpLinks(Product $product): array
    {
        return array_map(static fn (array $video): string => $video['watch'], $this->helpVideos($product));
    }

    /**
     * The eleven character id of a YouTube address of one of the configured hosts, in its watch, short, embed, shorts or live form.
     */
    public function youtubeId(string $address): ?string
    {
        $parts = parse_url(trim($address));
        $host = is_array($parts) ? Str::lower((string) ($parts['host'] ?? '')) : '';

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ! in_array($host, array_map('strval', config()->array('uploads.product_video.link_hosts')), true)) {
            return null;
        }

        $segments = array_values(array_filter(explode('/', (string) ($parts['path'] ?? '')), static fn (string $part): bool => $part !== ''));

        if ($host === 'youtu.be') {
            $candidate = $segments[0] ?? '';
        } elseif (in_array($segments[0] ?? '', ['embed', 'shorts', 'live'], true)) {
            $candidate = $segments[1] ?? '';
        } else {
            parse_str((string) ($parts['query'] ?? ''), $query);
            $candidate = is_string($query['v'] ?? null) ? $query['v'] : '';
        }

        return preg_match(self::ID_PATTERN, $candidate) === 1 ? $candidate : null;
    }
}

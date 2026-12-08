<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Seo\StoreHead;
use App\Settings\LegalSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * The ETBİS badge of the footer (TCB-12): shown only when both the picture and an https verification address are set. The
 * picture is a file uploaded on the media disk (or an address typed before uploads existed) and carries its real size.
 */
final readonly class EtbisBadge
{
    private const int DISPLAY_HEIGHT = 64;

    /** The measured size of a badge image is kept for a day; the image itself rarely changes. */
    private const int SIZE_CACHE_SECONDS = 86400;

    public function __construct(private LegalSettings $legal, private StoreHead $head) {}

    /**
     * @return array{href: string, src: string, width: int, height: int}|null
     */
    public function resolve(): ?array
    {
        $href = (string) $this->legal->etbis_verification_url;
        $image = (string) $this->legal->etbis_badge_image;
        // A path that already starts at the site root is used as written; a stored upload is served from the brand disk.
        $src = str_starts_with($image, '/') ? $image : $this->head->brandFileUrl($image);

        if (! str_starts_with($href, 'https://') || $src === null) {
            return null;
        }

        [$width, $height] = $this->size($image);

        return ['href' => $href, 'src' => $src, 'width' => $width, 'height' => $height];
    }

    /**
     * The picture's own proportions scaled to the display height; a square when it cannot be measured.
     *
     * @return array{int, int}
     */
    private function size(string $image): array
    {
        $square = [self::DISPLAY_HEIGHT, self::DISPLAY_HEIGHT];

        if (preg_match('#^(https?:)?//#', $image) === 1) {
            return $square;
        }

        $path = ltrim((string) preg_replace('#^/?storage/#', '', $image), '/');

        /** @var array{int, int} $size */
        $size = Cache::remember('etbis-badge-size:'.md5($path), self::SIZE_CACHE_SECONDS, static function () use ($path, $square): array {
            $disk = Storage::disk(config()->string('pwa.disk'));
            $measured = $disk->exists($path) ? getimagesizefromstring((string) $disk->get($path)) : false;

            return $measured === false || $measured[1] <= 0 ? $square : [(int) round($measured[0] * self::DISPLAY_HEIGHT / $measured[1]), self::DISPLAY_HEIGHT];
        });

        return $size;
    }
}

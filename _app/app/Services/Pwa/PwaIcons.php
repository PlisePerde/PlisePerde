<?php

declare(strict_types=1);

namespace App\Services\Pwa;

use App\Services\Appearance\BrandColour;
use App\Services\Routing\SiteUrl;
use App\Settings\GeneralSettings;
use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * The manifest icons (PWA-31): one source image from `general.pwa_icon` is scaled to every size in `config('pwa.icon_sizes')` and to a
 * maskable icon whose artwork stays inside the safe zone. The files are written once next to a fingerprint of the source, so a new
 * source gets new URLs and the browser never keeps an old icon. Without a readable source image the shop's own mark (a square in the
 * theme colour, the one the storefront header draws next to the brand name) stands in, so the site stays installable and every tab has an icon.
 */
final readonly class PwaIcons
{
    public function __construct(private GeneralSettings $general) {}

    /**
     * @return list<array{src: string, sizes: string, type: string, purpose?: string}>
     */
    public function entries(): array
    {
        $source = $this->sourcePath();
        $disk = Storage::disk(config()->string('pwa.disk'));
        $fingerprint = $this->fingerprint();
        $entries = [];

        foreach (config()->array('pwa.icon_sizes') as $size) {
            $entries[] = $this->entry($disk, $source, $fingerprint, max(1, (int) $size), false);
        }

        $entries[] = $this->entry($disk, $source, $fingerprint, max(1, config()->integer('pwa.maskable_size')), true);

        return array_values(array_filter($entries));
    }

    /** Changes with the source picture and with the brand colour, so a new icon always gets a new address. */
    public function fingerprint(): string
    {
        $source = $this->sourcePath();
        $colour = app(BrandColour::class)->primary();

        return $source === null
            ? 'default-'.substr(sha1($colour), 0, 8)
            : substr(sha1($source.'|'.filesize($source).'|'.filemtime($source).'|'.$colour), 0, 12);
    }

    /**
     * The plain icon as PNG bytes in a chosen size, for pictures that are built around it (the launch screens).
     *
     * @param  int<1, max>  $size
     */
    public function artwork(int $size): string
    {
        return $this->render($this->sourcePath(), $size, false);
    }

    /** The address of the icon that survives rounding: opaque, with the artwork inside the safe zone. */
    public function maskableSrc(): ?string
    {
        return array_find($this->entries(), static fn (array $entry): bool => isset($entry['purpose']))['src'] ?? null;
    }

    /**
     * @param  int<1, max>  $size
     * @return array{src: string, sizes: string, type: string, purpose?: string}|null
     */
    private function entry(Filesystem $disk, ?string $source, string $fingerprint, int $size, bool $maskable): ?array
    {
        $path = config()->string('pwa.icon_folder').'/'.$fingerprint.'-'.$size.($maskable ? '-maskable' : '').'.png';

        if (! $disk->exists($path)) {
            $png = $this->render($source, $size, $maskable);

            // A failed render must not leave an empty file behind: it would count as "there" until the picture changes.
            if ($png === '') {
                return null;
            }

            $disk->put($path, $png, 'public');
        }

        $entry = ['src' => SiteUrl::ownPath($disk->url($path)), 'sizes' => $size.'x'.$size, 'type' => 'image/png'];

        return $maskable ? $entry + ['purpose' => 'maskable'] : $entry;
    }

    private function sourcePath(): ?string
    {
        $icon = $this->general->pwa_icon;

        if ($icon === null || $icon === '') {
            return null;
        }

        $disk = Storage::disk(config()->string('pwa.disk'));
        $relative = ltrim((string) preg_replace('#^/?storage/#', '', $icon), '/');

        return $disk->exists($relative) && @getimagesize($disk->path($relative)) !== false ? $disk->path($relative) : null;
    }

    /**
     * @param  int<1, max>  $size
     */
    private function render(?string $source, int $size, bool $maskable): string
    {
        if ($source === null) {
            return $this->renderDefaultMark($size);
        }

        // A picture whose size reads but whose data is broken must give no icon, not an error page for the manifest.
        $original = @imagecreatefromstring((string) file_get_contents($source));
        $canvas = imagecreatetruecolor($size, $size);

        if (! $original instanceof GdImage || ! $canvas instanceof GdImage) {
            return '';
        }

        if ($maskable) {
            imagefill($canvas, 0, 0, $this->themeColour($canvas));
            $artwork = (int) round($size * config()->integer('pwa.maskable_artwork_percent') / 100);
            $offset = intdiv($size - $artwork, 2);
        } else {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, (int) imagecolorallocatealpha($canvas, 0, 0, 0, 127));
            $artwork = $size;
            $offset = 0;
        }

        imagecopyresampled($canvas, $original, $offset, $offset, 0, 0, $artwork, $artwork, imagesx($original), imagesy($original));

        if (! $maskable) {
            $this->roundCorners($canvas, $size);
        }

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }

    /**
     * Makes the four corners of an install icon soft: pixels outside the quarter circles turn transparent. A maskable icon is
     * left square because the system cuts its own shape.
     *
     * @param  int<1, max>  $size
     */
    private function roundCorners(GdImage $canvas, int $size): void
    {
        $radius = (int) round($size * config()->integer('pwa.corner_radius_percent') / 100);
        $clear = (int) imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagealphablending($canvas, false);

        for ($x = 0; $x < $radius; $x++) {
            for ($y = 0; $y < $radius; $y++) {
                if (($radius - $x - 0.5) ** 2 + ($radius - $y - 0.5) ** 2 <= $radius ** 2) {
                    continue;
                }

                foreach ([[$x, $y], [$size - 1 - $x, $y], [$x, $size - 1 - $y], [$size - 1 - $x, $size - 1 - $y]] as [$px, $py]) {
                    imagesetpixel($canvas, $px, $py, $clear);
                }
            }
        }
    }

    /**
     * The fallback icon: a white square on the theme colour, sized to stay inside the maskable safe zone, so one picture serves both purposes.
     *
     * @param  int<1, max>  $size
     */
    private function renderDefaultMark(int $size): string
    {
        $canvas = imagecreatetruecolor($size, $size);

        if (! $canvas instanceof GdImage) {
            return '';
        }

        imagefill($canvas, 0, 0, $this->themeColour($canvas));
        $edge = (int) round($size * config()->integer('pwa.default_mark_percent') / 100);
        $offset = intdiv($size - $edge, 2);
        imagefilledrectangle($canvas, $offset, $offset, $offset + $edge - 1, $offset + $edge - 1, (int) imagecolorallocate($canvas, 255, 255, 255));

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }

    /** The address of the largest generated icon, for places that need one picture (the share picture while none is chosen). */
    public function largestSrc(): ?string
    {
        $plain = array_filter($this->entries(), static fn (array $entry): bool => ! isset($entry['purpose']));
        $largest = array_reduce($plain, static fn (?array $best, array $entry): array => $best === null || (int) $entry['sizes'] > (int) $best['sizes'] ? $entry : $best);

        return $largest['src'] ?? null;
    }

    private function themeColour(GdImage $canvas): int
    {
        $hex = ltrim(app(BrandColour::class)->primary(), '#');

        return (int) imagecolorallocate($canvas, $this->channel($hex, 0), $this->channel($hex, 2), $this->channel($hex, 4));
    }

    /**
     * @return int<0, 255>
     */
    private function channel(string $hex, int $offset): int
    {
        return max(0, min(255, (int) hexdec(substr($hex, $offset, 2))));
    }
}

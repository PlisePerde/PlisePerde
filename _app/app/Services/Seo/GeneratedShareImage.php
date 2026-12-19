<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Appearance\BrandColour;
use App\Services\Localization\TurkishText;
use App\Services\Settings\RasterLogo;
use App\Settings\GeneralSettings;
use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * The shop-wide share picture while none is uploaded in the SEO settings: a 1200x630 PNG (the size social networks and search
 * engines expect for a large preview) made from the brand data alone, the logo on white when one is set, else the brand name in white
 * on the theme colour. The file is named after the brand (`seo/{brand}-og-image.png`, no fingerprint in the name); a newer logo redraws it
 * and the address carries the file's time, so a shared card never shows the old picture from a cache.
 */
final readonly class GeneratedShareImage
{
    public function __construct(private GeneralSettings $general) {}

    /** The public address of the generated picture, or null when it cannot be drawn (no GD/FreeType or an unwritable disk). */
    public function url(): ?string
    {
        if (! function_exists('imagettftext') || trim($this->general->brand_name) === '') {
            return null;
        }

        $disk = Storage::disk(config()->string('pwa.disk'));
        $logo = $this->logoPath();
        $path = config()->string('seo.share_image.folder').'/'.app(TurkishText::class)->slug($this->general->brand_name).'-og-image.png';

        if (! $disk->exists($path) || ($logo !== null && filemtime($logo) > $disk->lastModified($path))) {
            $png = $this->render($logo);

            if ($png === '') {
                return null;
            }

            $disk->put($path, $png, 'public');
        }

        return $disk->url($path).'?v='.$disk->lastModified($path);
    }

    private function render(?string $logo): string
    {
        $width = max(1, config()->integer('seo.share_image.width'));
        $height = max(1, config()->integer('seo.share_image.height'));
        $canvas = imagecreatetruecolor($width, $height);

        if (! $canvas instanceof GdImage) {
            return '';
        }

        $original = $logo === null ? false : @imagecreatefromstring((string) file_get_contents($logo));

        if ($original instanceof GdImage) {
            imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
            $this->drawLogo($canvas, $original, $width, $height);
        } else {
            $hex = ltrim(app(BrandColour::class)->primary(), '#');
            imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, $this->channel($hex, 0), $this->channel($hex, 2), $this->channel($hex, 4)));
            $this->drawName($canvas, $width, $height);
        }

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }

    private function drawLogo(GdImage $canvas, GdImage $logo, int $width, int $height): void
    {
        $scale = min($width * config()->integer('seo.share_image.logo_width_percent') / 100 / imagesx($logo), $height * config()->integer('seo.share_image.logo_height_percent') / 100 / imagesy($logo));
        $w = max(1, (int) round(imagesx($logo) * $scale));
        $h = max(1, (int) round(imagesy($logo) * $scale));

        imagecopyresampled($canvas, $logo, intdiv($width - $w, 2), intdiv($height - $h, 2), 0, 0, $w, $h, imagesx($logo), imagesy($logo));
    }

    private function drawName(GdImage $canvas, int $width, int $height): void
    {
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $name = trim($this->general->brand_name);
        $size = 88.0;

        $maxWidth = $width * config()->integer('seo.share_image.name_width_percent') / 100;

        // Shrink until the name fits in its share of the width.
        do {
            $box = imagettfbbox($size, 0, $font, $name);
            $textWidth = $box === false ? 0 : abs($box[4] - $box[0]);
            $size -= 4;
        } while ($textWidth > $maxWidth && $size > 24);

        $box = (array) imagettfbbox($size + 4, 0, $font, $name);
        $x = intdiv($width - abs($box[4] - $box[0]), 2);
        $y = intdiv($height + abs($box[5] - $box[1]), 2);

        imagettftext($canvas, $size + 4, 0, $x, $y, (int) imagecolorallocate($canvas, 255, 255, 255), $font, $name);
    }

    private function logoPath(): ?string
    {
        $logo = app(RasterLogo::class)->path();

        if ($logo === null || $logo === '' || preg_match('#^(https?:)?//#', $logo) === 1) {
            return null;
        }

        $disk = Storage::disk(config()->string('pwa.disk'));
        $relative = ltrim((string) preg_replace('#^/?storage/#', '', $logo), '/');

        return $disk->exists($relative) && @getimagesize($disk->path($relative)) !== false ? $disk->path($relative) : null;
    }

    /**
     * @return int<0, 255>
     */
    private function channel(string $hex, int $offset): int
    {
        return max(0, min(255, (int) hexdec(substr($hex, $offset, 2))));
    }
}

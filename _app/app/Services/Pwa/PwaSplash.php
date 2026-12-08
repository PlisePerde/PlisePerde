<?php

declare(strict_types=1);

namespace App\Services\Pwa;

use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * The launch pictures of the installed app on iPhone and iPad (ADR-0766). iOS shows one only when it matches the screen to the
 * pixel, so every known screen has a portrait and a landscape picture: the app icon in the middle of the page background.
 * A picture is drawn the first time a device asks for it; sizes outside `config('pwa.splash_screens')` are never drawn.
 */
final readonly class PwaSplash
{
    public function __construct(private PwaIcons $icons) {}

    /** The address with `{w}` and `{h}` left for the device to fill in; the version changes with icon and colour. */
    public function addressTemplate(): string
    {
        return str_replace('0x0', '{w}x{h}', route('pwa.splash', ['width' => 0, 'height' => 0, 'v' => $this->version()], false));
    }

    public function allows(int $width, int $height): bool
    {
        return in_array([min($width, $height), max($width, $height)], config()->array('pwa.splash_screens'), true);
    }

    /** The PNG bytes of one screen, or an empty string when it cannot be drawn. */
    public function picture(int $width, int $height): string
    {
        if ($width < 1 || $height < 1 || ! $this->allows($width, $height)) {
            return '';
        }

        $disk = Storage::disk(config()->string('pwa.disk'));
        $path = config()->string('pwa.splash_folder').'/'.$this->version().'-'.$width.'x'.$height.'.png';

        if ($disk->exists($path)) {
            return (string) $disk->get($path);
        }

        $png = $this->render($width, $height);

        if ($png !== '') {
            $disk->put($path, $png, 'public');
        }

        return $png;
    }

    public function version(): string
    {
        return substr(sha1($this->icons->fingerprint().'|'.config()->string('store.background_color').'|'.config()->integer('pwa.splash_icon_percent')), 0, 12);
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    private function render(int $width, int $height): string
    {
        $edge = max(1, (int) round(min($width, $height) * config()->integer('pwa.splash_icon_percent') / 100));
        $icon = @imagecreatefromstring($this->icons->artwork($edge));
        $canvas = imagecreatetruecolor($width, $height);

        if (! $icon instanceof GdImage || ! $canvas instanceof GdImage) {
            return '';
        }

        $hex = ltrim(config()->string('store.background_color'), '#');
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, max(0, min(255, (int) hexdec(substr($hex, 0, 2)))), max(0, min(255, (int) hexdec(substr($hex, 2, 2)))), max(0, min(255, (int) hexdec(substr($hex, 4, 2))))));
        imagecopy($canvas, $icon, intdiv($width - $edge, 2), intdiv($height - $edge, 2), 0, 0, $edge, $edge);

        ob_start();
        imagepng($canvas, null, 9);

        return (string) ob_get_clean();
    }
}

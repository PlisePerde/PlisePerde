<?php

declare(strict_types=1);

namespace App\Services\Pwa;

use App\Services\Routing\SiteUrl;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The manifest `screenshots` (PWA-31). The pictures staff uploaded in the general settings win; whether one is for phones or
 * wide screens is read from its shape. Without any, files in the screenshot folder named after their form factor
 * (`narrow-1.png`, `wide-1.png`) are listed. The size is read from the file, a file that is not an image is skipped, and no
 * screenshots means no `screenshots` entry at all.
 */
final readonly class PwaScreenshots
{
    private const array TYPES = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp'];

    public function __construct(private GeneralSettings $general) {}

    /**
     * @return list<array{src: string, sizes: string, type: string, form_factor: string}>
     */
    public function entries(): array
    {
        $disk = Storage::disk(config()->string('pwa.disk'));
        $uploaded = array_values($this->general->pwa_screenshots);
        $entries = [];

        foreach ($uploaded === [] ? $disk->files(config()->string('pwa.screenshot_folder')) : $uploaded as $path) {
            $named = $uploaded === [] ? $this->formFactor(basename($path)) : null;
            $type = self::TYPES[Str::lower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
            $size = ($uploaded === [] && $named === null) || $type === null || ! $disk->exists($path) ? false : @getimagesize($disk->path($path));

            if ($size === false) {
                continue;
            }

            $entries[] = ['src' => SiteUrl::ownPath($disk->url($path)), 'sizes' => $size[0].'x'.$size[1], 'type' => $type, 'form_factor' => $named ?? $this->shapeOf($size[0], $size[1])];
        }

        // Uploaded pictures keep the order staff gave them inside their form factor.
        usort($entries, static fn (array $a, array $b): int => $uploaded === [] ? [$a['form_factor'], $a['src']] <=> [$b['form_factor'], $b['src']] : $a['form_factor'] <=> $b['form_factor']);

        return $entries;
    }

    private function shapeOf(int $width, int $height): string
    {
        $factors = config()->array('pwa.screenshot_form_factors');

        return (string) $factors[$width > $height ? 'wide' : 'narrow'];
    }

    private function formFactor(string $name): ?string
    {
        foreach (config()->array('pwa.screenshot_form_factors') as $prefix => $formFactor) {
            if (str_starts_with($name, $prefix.'-')) {
                return (string) $formFactor;
            }
        }

        return null;
    }
}

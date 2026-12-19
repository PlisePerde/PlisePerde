<?php

declare(strict_types=1);

namespace App\Services\Documents\Catalog;

use App\Enums\FabricEdge;
use App\Services\Catalog\Colours\ColourLuminance;
use GdImage;

/**
 * The pictures of the printed catalogue (spec 112): DomPDF cuts no shapes, so a fabric leaf is drawn here with its right edge following
 * the cross-section of the cloth, over the product photo or, without one, in the recorded colour of the fabric.
 */
final class CatalogLeafPicture
{
    private const int WIDTH = 480;

    private const int QUALITY = 86;

    private const int EDGE_DEPTH = 24;

    private const float PLEAT_HEIGHT = 40.0;

    /** The part of a product photo that shows only cloth: left, top and width as shares of the picture (the page's own crop, catalogue-book.css). */
    private const array CLOTH = ['x' => 0.22, 'y' => 0.26, 'width' => 0.26];

    /**
     * One leaf as a JPEG.
     *
     * @param  string|null  $photo  the file of the photo, or null to draw the cloth
     * @param  bool  $crop  whether the photo shows a blind, of which only the cloth is wanted
     */
    public function leaf(string $hex, FabricEdge $edge, ?string $photo, bool $crop, int $pleats): string
    {
        $height = (int) ($pleats * self::PLEAT_HEIGHT);
        $source = $photo === null ? null : $this->open($photo);
        $cloth = $source instanceof GdImage ? $this->photographed($source, $height, $crop) : $this->drawn($hex, $height);

        $leaf = $this->canvas(self::WIDTH, $height);
        imagefill($leaf, 0, 0, $this->colour($leaf, [255, 255, 255]));
        $line = $this->colour($leaf, [150, 156, 165]);
        $previous = self::WIDTH;

        for ($y = 0; $y < $height; $y++) {
            $x = (int) round(self::WIDTH - self::EDGE_DEPTH + self::EDGE_DEPTH * $this->reach($edge, fmod($y, self::PLEAT_HEIGHT) / self::PLEAT_HEIGHT));
            imagecopy($leaf, $cloth, 0, $y, 0, $y, $x, 1);
            imageline($leaf, min($previous, $x) - 1, $y, max($previous, $x) - 1, $y, $line);
            $previous = $x;
        }

        return $this->jpeg($leaf);
    }

    /**
     * A photo cut to a proportion around its middle, or null when the file cannot be read.
     */
    public function photo(string $file, int $width, int $height): ?string
    {
        $source = $this->open($file);

        if (! $source instanceof GdImage) {
            return null;
        }

        $scale = min(imagesx($source) / $width, imagesy($source) / $height);
        [$cutWidth, $cutHeight] = [(int) ($width * $scale), (int) ($height * $scale)];
        $photo = $this->canvas($width, $height);
        imagecopyresampled($photo, $source, 0, 0, intdiv(imagesx($source) - $cutWidth, 2), intdiv(imagesy($source) - $cutHeight, 2), $width, $height, $cutWidth, $cutHeight);

        return $this->jpeg($photo);
    }

    /** How far the edge reaches at a place inside one pleat (0 to 1): a point in the middle, or the flat side of a cell. */
    private function reach(FabricEdge $edge, float $place): float
    {
        return match ($edge) {
            FabricEdge::Pleat => 1 - abs(2 * $place - 1),
            FabricEdge::Cell => min(1.0, min($place, 1 - $place) * 3.4),
        };
    }

    private function photographed(GdImage $source, int $height, bool $crop): GdImage
    {
        $cloth = $this->canvas(self::WIDTH, $height);
        $width = imagesx($source);

        if ($crop) {
            $cutWidth = (int) ($width * self::CLOTH['width']);
            imagecopyresampled($cloth, $source, 0, 0, (int) ($width * self::CLOTH['x']), (int) ($width * self::CLOTH['y']), self::WIDTH, $height, $cutWidth, (int) ($cutWidth * $height / self::WIDTH));

            return $cloth;
        }

        $scale = min($width / self::WIDTH, imagesy($source) / $height);
        imagecopyresampled($cloth, $source, 0, 0, 0, 0, self::WIDTH, $height, (int) (self::WIDTH * $scale), (int) ($height * $scale));

        return $cloth;
    }

    /** The cloth as folded rows: every pleat falls from light to shade; a dark cloth is drawn lighter so its folds stay visible. */
    private function drawn(string $hex, int $height): GdImage
    {
        $cloth = $this->canvas(self::WIDTH, $height);
        $colour = [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
        $isDark = ColourLuminance::isDark($hex);

        for ($y = 0; $y < $height; $y++) {
            $place = fmod($y, self::PLEAT_HEIGHT) / self::PLEAT_HEIGHT;
            $light = $place < 0.5 ? 1 - 0.32 * $place : 0.78 + 0.32 * ($place - 0.5);
            $lift = $isDark ? 14 : 0;
            imageline($cloth, 0, $y, self::WIDTH, $y, $this->colour($cloth, array_map(static fn (int $channel): int => (int) ($channel * ($isDark ? $light * 1.1 + 0.12 : $light) + $lift), $colour)));
        }

        return $cloth;
    }

    private function open(string $file): ?GdImage
    {
        $bytes = is_file($file) ? file_get_contents($file) : false;
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);

        return $image instanceof GdImage ? $image : null;
    }

    private function canvas(int $width, int $height): GdImage
    {
        $canvas = imagecreatetruecolor(max(1, $width), max(1, $height));

        return $canvas instanceof GdImage ? $canvas : throw new \RuntimeException('A catalogue picture cannot be drawn.');
    }

    /**
     * @param  array<int, int>  $channels
     */
    private function colour(GdImage $image, array $channels): int
    {
        [$red, $green, $blue] = array_map(static fn (int $channel): int => max(0, min(255, $channel)), array_values($channels));

        return (int) imagecolorallocate($image, $red, $green, $blue);
    }

    private function jpeg(GdImage $image): string
    {
        ob_start();
        imagejpeg($image, null, self::QUALITY);

        return (string) ob_get_clean();
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Appearance;

use App\Services\Localization\TurkishText;
use App\Settings\AppearanceSettings;

/**
 * The one brand colour of the shop (`appearance.brand_colour`, ADR-0765) and the shades drawn from it. Browser bar, manifest,
 * app icons, panels, e-mails and documents all ask here. While the colour is the one the stylesheet was built with, its own
 * palette is used as it is; another colour is mixed with white and black into the same eleven steps.
 */
final class BrandColour
{
    /** Text on the brand colour has to stay readable, in white or in the ink of the storefront (WCAG 2.2 AA, 1.4.3). */
    public const float MINIMUM_CONTRAST = 4.5;

    /** The ink the storefront prints on the brand colour (`gray-950`), the `--color-action-primary-fg` role. */
    private const string INK = '#0a0a0a';

    private const string PATTERN = '/^#[0-9a-f]{6}$/i';

    /** Share of white (positive) or black (negative) mixed into the colour for each step, in percent. */
    private const array STEPS = [50 => 93, 100 => 85, 200 => 72, 300 => 52, 400 => 31, 500 => 13, 600 => 0, 700 => -17, 800 => -32, 900 => -46, 950 => -66];

    public function primary(): string
    {
        // Error, offline and maintenance pages ask while the database may be the thing that is down.
        $chosen = (string) rescue(static fn (): string => app(AppearanceSettings::class)->brand_colour, '', false);

        return preg_match(self::PATTERN, $chosen) === 1 ? app(TurkishText::class)->lower($chosen, 'en') : $this->built();
    }

    public function isDefault(): bool
    {
        return $this->primary() === $this->built();
    }

    /**
     * @return array<int, string>
     */
    public function palette(): array
    {
        if ($this->isDefault()) {
            /** @var array<int, string> $palette */
            $palette = config()->array('store.primary_palette');

            return $palette;
        }

        $channels = $this->channels($this->primary());

        return array_map(fn (int $share): string => $this->hex(array_map(
            static fn (int $channel): int => (int) round($share >= 0 ? $channel + (255 - $channel) * $share / 100 : $channel * (100 + $share) / 100),
            $channels,
        )), self::STEPS);
    }

    /** The address of the stylesheet that repaints the built one, or null while the colour is the built one. */
    public function stylesheetUrl(): ?string
    {
        return $this->isDefault() ? null : route('theme.stylesheet', ['v' => $this->version()], false);
    }

    public function version(): string
    {
        return substr(sha1(implode('|', $this->palette())), 0, 12);
    }

    public function stylesheet(): string
    {
        $lines = [];

        foreach ($this->palette() as $step => $colour) {
            $lines[] = "--color-primary-{$step}:{$colour}";
        }

        // The built stylesheet prints ink on the brand colour; a colour dark enough for white text takes white.
        if ($this->prefersWhiteText($this->primary())) {
            $lines[] = '--color-action-primary-fg:#ffffff';
        }

        return ':root{'.implode(';', $lines).'}';
    }

    /** True when text in the ink or in white can be read on the colour (WCAG AA); the panel accepts no other colour. */
    public function isReadable(string $colour): bool
    {
        return max($this->contrastWithWhite($colour), $this->contrastWithInk($colour)) >= self::MINIMUM_CONTRAST;
    }

    /** Contrast of the storefront ink on a colour written as #rrggbb; 0 for anything else. */
    public function contrastWithInk(string $colour): float
    {
        return $this->contrast($colour, self::INK);
    }

    /** Contrast of white text on a colour written as #rrggbb; 0 for anything else. */
    public function contrastWithWhite(string $colour): float
    {
        return $this->contrast($colour, '#ffffff');
    }

    private function prefersWhiteText(string $colour): bool
    {
        return $this->contrastWithWhite($colour) > $this->contrastWithInk($colour);
    }

    private function contrast(string $colour, string $other): float
    {
        if (preg_match(self::PATTERN, $colour) !== 1) {
            return 0.0;
        }

        $lighter = max($this->luminance($colour), $this->luminance($other));
        $darker = min($this->luminance($colour), $this->luminance($other));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function luminance(string $colour): float
    {
        [$red, $green, $blue] = array_map(static function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $this->channels($colour));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    private function built(): string
    {
        return config()->string('store.theme_color');
    }

    /**
     * @return array{int, int, int}
     */
    private function channels(string $colour): array
    {
        $hex = ltrim($colour, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }

    /**
     * @param  array<int, int>  $channels
     */
    private function hex(array $channels): string
    {
        return '#'.implode('', array_map(static fn (int $channel): string => str_pad(dechex(max(0, min(255, $channel))), 2, '0', STR_PAD_LEFT), $channels));
    }
}

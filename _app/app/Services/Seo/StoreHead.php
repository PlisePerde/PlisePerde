<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Localization\Locales;
use App\Services\Pwa\PwaIcons;
use App\Services\Routing\SiteUrl;
use Illuminate\Support\Facades\Storage;

/**
 * The locale-dependent values of the storefront `<head>` (ADR 0081), kept out of the layout view: the language tag, the
 * Open Graph type, the web app manifest address and the tab icon.
 */
final readonly class StoreHead
{
    public const string EMPTY_ICON = 'data:,';

    public function __construct(private Locales $locales, private PwaIcons $icons) {}

    public function languageTag(string $locale): string
    {
        $tag = $this->locales->active()->where('code', $locale)->pluck('language_tag')->first();

        return is_string($tag) ? $tag : str_replace('_', '-', $locale);
    }

    /**
     * `<html lang>` of a page (translation.md section 2): the shop's main language is written by its code (`tr`), the others
     * by their language tag (`en-US`). Falls back to the code when the language table cannot be read (error pages).
     */
    public function htmlLanguage(string $locale): string
    {
        return rescue(fn (): string => $locale === $this->locales->default()->code ? $locale : $this->languageTag($locale), str_replace('_', '-', $locale), false);
    }

    /**
     * `rtl` for a right-to-left language, otherwise null (left to right is the browser default, so nothing is printed).
     */
    public function direction(string $locale): ?string
    {
        return rescue(fn (): ?string => $this->locales->active()->firstWhere('code', $locale)?->direction === 'rtl' ? 'rtl' : null, null, false);
    }

    public function openGraphType(string $pageType): string
    {
        return match ($pageType) {
            'product' => 'product',
            'blog-post' => 'article',
            default => 'website',
        };
    }

    public function manifestUrl(string $locale): string
    {
        $default = rescue(fn (): string => $this->locales->default()->code, config()->string('app.locale'), false);

        return $locale === $default ? url('/manifest.webmanifest') : url('/'.$locale.'/manifest.webmanifest');
    }

    /**
     * The tab icon: the file chosen in `general.favicon` (an address or a path on the media disk), else the generated app icon, else an
     * empty inline icon, so the browser never asks for `/favicon.ico`.
     */
    public function faviconUrl(?string $favicon): string
    {
        return $this->brandFileUrl($favicon) ?? $this->appleTouchIconUrl() ?? self::EMPTY_ICON;
    }

    /** The public address of a brand picture chosen in the settings (an address or a media-disk path), or null while none is chosen. */
    public function brandFileUrl(?string $file): ?string
    {
        if ($file === null || trim($file) === '') {
            return null;
        }

        if (preg_match('#^(https?:)?//#', $file) === 1) {
            return $file;
        }

        return SiteUrl::ownPath(Storage::disk(config()->string('pwa.disk'))->url(ltrim((string) preg_replace('#^/?storage/#', '', $file), '/')));
    }

    /**
     * The home-screen icon of iOS: the maskable icon, because iOS fills transparent corners with black and rounds them itself.
     */
    public function appleTouchIconUrl(): ?string
    {
        return $this->icons->maskableSrc();
    }
}

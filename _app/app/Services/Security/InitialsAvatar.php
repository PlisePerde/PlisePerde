<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Services\Localization\TurkishText;

/**
 * The panel avatar of someone without a photo, drawn here as an inline image. Filament's default provider would send the member's
 * name to a third party (ui-avatars.com) and the panel's `img-src` would block it anyway (EK E:1750).
 */
final readonly class InitialsAvatar
{
    private const int MAX_LETTERS = 2;

    private const string BACKGROUND = '#e5e7eb';

    private const string FOREGROUND = '#374151';

    public function __construct(private TurkishText $text) {}

    public function dataUri(string $name): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="64" height="64">'
            .'<rect width="64" height="64" fill="'.self::BACKGROUND.'"/>'
            .'<text x="32" y="32" fill="'.self::FOREGROUND.'" font-family="system-ui, sans-serif" font-size="26" text-anchor="middle" dominant-baseline="central">'
            .htmlspecialchars($this->initials($name), ENT_XML1 | ENT_QUOTES, 'UTF-8')
            .'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function initials(string $name): string
    {
        $letters = collect(preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->take(self::MAX_LETTERS)
            ->map(static fn (string $word): string => mb_substr($word, 0, 1))
            ->implode('');

        return $this->text->upper($letters);
    }
}

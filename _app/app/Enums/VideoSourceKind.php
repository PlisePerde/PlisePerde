<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Where the picture and sound of a video come from (spec 110): a file of the media library, a provider link or a direct address.
 */
enum VideoSourceKind: string implements HasLabel
{
    use HasTranslatedLabel;
    case Library = 'library';
    case Youtube = 'youtube';
    case Vimeo = 'vimeo';
    case Dailymotion = 'dailymotion';
    case Link = 'link';

    public static function labelGroup(): string
    {
        return 'video_admin.source';
    }

    /**
     * A provider whose player is an iframe (the file and the direct address play in the page's own video element).
     */
    public function isEmbed(): bool
    {
        return in_array($this, [self::Youtube, self::Vimeo, self::Dailymotion], true);
    }
}

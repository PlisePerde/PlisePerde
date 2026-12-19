<?php

declare(strict_types=1);

namespace App\Services\Video;

use App\Enums\VideoSourceKind;

/**
 * A video address read as a provider's video (spec 110): the source, the id the player needs and the address kept with the video.
 */
final readonly class VideoLink
{
    public function __construct(
        public VideoSourceKind $source,
        public ?string $id,
        public ?string $hash,
        public string $url,
    ) {}
}

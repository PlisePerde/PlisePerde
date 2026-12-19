<?php

declare(strict_types=1);

namespace App\Exceptions\Video;

use RuntimeException;

/**
 * Why a video could not be saved; `reason` is the key of the staff-facing message (`video_admin.errors.{reason}`).
 */
final class VideoException extends RuntimeException
{
    private function __construct(public readonly string $reason)
    {
        parent::__construct('Video not saved: '.$reason);
    }

    public static function badLink(): self
    {
        return new self('bad_link');
    }

    public static function fileRequired(): self
    {
        return new self('file_required');
    }

    public static function notAVideo(): self
    {
        return new self('not_a_video');
    }

    public static function titleRequired(): self
    {
        return new self('title_required');
    }

    public static function duplicate(): self
    {
        return new self('duplicate');
    }
}

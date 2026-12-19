<?php

declare(strict_types=1);

namespace App\Exceptions\Media;

use RuntimeException;

/**
 * Why a media library change was refused; `reason` is the key of the staff-facing message (`media_library.errors.{reason}`).
 */
final class MediaException extends RuntimeException
{
    private function __construct(public readonly string $reason)
    {
        parent::__construct('Media change refused: '.$reason);
    }

    public static function folderCycle(): self
    {
        return new self('folder_cycle');
    }

    public static function folderNameTaken(): self
    {
        return new self('folder_name_taken');
    }

    public static function folderNotEmpty(): self
    {
        return new self('folder_not_empty');
    }

    public static function inUse(): self
    {
        return new self('in_use');
    }

    public static function typeRefused(): self
    {
        return new self('type_refused');
    }

    public static function videoTooLarge(): self
    {
        return new self('video_too_large');
    }

    public static function videoUnreadable(): self
    {
        return new self('video_unreadable');
    }

    public static function pixelsRefused(): self
    {
        return new self('pixels_refused');
    }

    public static function meaninglessName(): self
    {
        return new self('meaningless_name');
    }

    public static function notInTrash(): self
    {
        return new self('not_in_trash');
    }
}

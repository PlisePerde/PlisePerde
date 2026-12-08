<?php

declare(strict_types=1);

namespace App\Services\Security;

/**
 * Wipes the descriptive metadata of an MP4/QuickTime file (GPS position, device, owner) without touching picture or sound
 * (SEC-51). Every `udta`, `meta` and `uuid` box is turned into an empty `free` box of the same length, so no byte moves and
 * the sample offsets stay valid. Other containers (WebM) are returned unchanged.
 */
final class VideoMetadataScrubber
{
    private const array CONTAINERS = ['moov', 'trak', 'mdia'];

    private const array METADATA = ['udta', 'meta', 'uuid'];

    private const int HEADER_BYTES = 8;

    private const int LARGE_HEADER_BYTES = 16;

    public function scrub(string $contents): string
    {
        if (substr($contents, 4, 4) !== 'ftyp') {
            return $contents;
        }

        $this->walk($contents, 0, strlen($contents));

        return $contents;
    }

    private function walk(string &$contents, int $offset, int $end): void
    {
        while ($offset + self::HEADER_BYTES <= $end) {
            $size = $this->integer(substr($contents, $offset, 4));
            $type = substr($contents, $offset + 4, 4);
            $header = self::HEADER_BYTES;

            if ($size === 1) {
                $header = self::LARGE_HEADER_BYTES;

                if ($offset + $header > $end) {
                    return;
                }

                $size = $this->integer(substr($contents, $offset + self::HEADER_BYTES, 8));
            } elseif ($size === 0) {
                $size = $end - $offset;
            }

            if ($size < $header || $size > $end - $offset) {
                return;
            }

            if (in_array($type, self::METADATA, true)) {
                $contents = substr_replace($contents, 'free', $offset + 4, 4);
                $contents = substr_replace($contents, str_repeat("\0", $size - $header), $offset + $header, $size - $header);
            } elseif (in_array($type, self::CONTAINERS, true)) {
                $this->walk($contents, $offset + $header, $offset + $size);
            }

            $offset += $size;
        }
    }

    private function integer(string $bytes): int
    {
        return (int) hexdec(bin2hex($bytes));
    }
}

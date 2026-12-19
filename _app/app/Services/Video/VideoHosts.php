<?php

declare(strict_types=1);

namespace App\Services\Video;

/**
 * The hosts the video page's content security policy must allow (spec 110): the player of every provider a published video uses and the
 * host of a directly linked file. A page without such a video names none of them.
 */
final class VideoHosts
{
    /**
     * @param  list<array<string, mixed>>  $videos  VideoHall items
     * @return array<string, list<string>> directive => origins
     */
    public static function of(array $videos): array
    {
        $frames = [];
        $media = [];

        foreach ($videos as $video) {
            $embed = $video['embed'] ?? null;
            $file = $video['file'] ?? null;

            if (is_string($embed) && ($origin = self::origin($embed)) !== null) {
                $frames[] = $origin;
            }

            if (is_string($file) && ($origin = self::origin($file)) !== null) {
                $media[] = $origin;
            }
        }

        return array_filter(['frame-src' => array_values(array_unique($frames)), 'media-src' => array_values(array_unique($media))]);
    }

    private static function origin(string $address): ?string
    {
        $parts = parse_url($address);

        return is_array($parts) && isset($parts['scheme'], $parts['host']) ? $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '') : null;
    }
}

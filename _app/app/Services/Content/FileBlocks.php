<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * Page blocks that hand a file to the reader (G-07): a video of the shop's own (or a link to one elsewhere) and a download.
 * A stored file always lives in the content folder of the public disk; any other path is refused.
 */
final class FileBlocks
{
    public const string FOLDER = 'content';

    private const int MAX_TITLE = 255;

    private const int MAX_TEXT = 1000;

    private const string PATH_PATTERN = '/^content\/[A-Za-z0-9][A-Za-z0-9._-]{0,180}$/D';

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null a video needs a file or a safe address
     */
    public static function video(array $data): ?array
    {
        $file = self::path($data['file'] ?? null, ['mp4', 'webm']);
        $url = is_string($data['url'] ?? null) ? trim($data['url']) : '';
        $url = $url !== '' && str_starts_with($url, 'https://') && LinkTarget::isValid($url) ? $url : '';

        if ($file === null && $url === '') {
            return null;
        }

        $title = self::plain($data['title'] ?? null, self::MAX_TITLE);
        $description = self::plain($data['description'] ?? null, self::MAX_TEXT);

        return ['type' => 'video'] + ($title === '' ? [] : ['title' => $title]) + ($description === '' ? [] : ['description' => $description])
            + ($file === null ? ['url' => $url] : ['file' => $file]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null a download needs its name and its file
     */
    public static function download(array $data): ?array
    {
        $file = self::path($data['file'] ?? null, ['pdf']);
        $title = self::plain($data['title'] ?? null, self::MAX_TITLE);

        if ($file === null || $title === '') {
            return null;
        }

        $description = self::plain($data['description'] ?? null, self::MAX_TEXT);

        return ['type' => 'download', 'title' => $title, 'file' => $file] + ($description === '' ? [] : ['description' => $description]);
    }

    /**
     * @param  list<string>  $extensions
     */
    private static function path(mixed $value, array $extensions): ?string
    {
        // The upload field gives its value as a list while the form holds it.
        $value = is_array($value) ? (array_first($value) ?? null) : $value;

        return is_string($value) && preg_match(self::PATH_PATTERN, $value) === 1 && ! str_contains($value, '..') && preg_match('/\.(?:'.implode('|', $extensions).')$/iD', $value) === 1 ? $value : null;
    }

    private static function plain(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(trim(strip_tags($value)), 0, $max) : '';
    }
}

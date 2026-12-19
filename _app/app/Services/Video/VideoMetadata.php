<?php

declare(strict_types=1);

namespace App\Services\Video;

use App\Enums\VideoSourceKind;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * What a provider says about a video, read once when the video is saved (spec 110): its title, its length when the provider gives
 * it, and the cover picture, downloaded to a temporary file for the media library. Only the hosts of `config/videos.php` are called
 * and the id is checked by `VideoLinks` first, so no pasted address decides where the server connects. A failure returns nothing and
 * the form asks for a cover by hand.
 */
final class VideoMetadata
{
    /**
     * @return array{title: string|null, duration_seconds: int|null, cover_path: string|null}
     */
    public function for(VideoLink $link): array
    {
        $empty = ['title' => null, 'duration_seconds' => null, 'cover_path' => null];

        if (! $link->source->isEmbed() || $link->id === null) {
            return $empty;
        }

        $provider = config()->array('videos.providers.'.$link->source->value);
        $watch = str_replace('{id}', $link->id, (string) $provider['watch']);
        $oembed = null;

        try {
            $response = Http::timeout(config()->integer('videos.http_timeout'))->acceptJson()->get(str_replace('{url}', rawurlencode($watch), (string) $provider['oembed']));
            $oembed = $response->successful() ? $response->json() : null;
        } catch (Throwable) {
            $oembed = null;
        }

        $oembed = is_array($oembed) ? $oembed : [];
        $thumbnail = is_string($oembed['thumbnail_url'] ?? null) ? $oembed['thumbnail_url'] : null;
        $candidates = $link->source === VideoSourceKind::Youtube
            ? array_map(static fn (string $file): string => 'https://'.config()->array('videos.providers.youtube.cover_hosts')[0].'/vi/'.$link->id.'/'.$file, config()->array('videos.youtube_cover_files'))
            : array_filter([$thumbnail]);

        return [
            'title' => is_string($oembed['title'] ?? null) && trim($oembed['title']) !== '' ? mb_substr(trim($oembed['title']), 0, 160) : null,
            'duration_seconds' => is_numeric($oembed['duration'] ?? null) ? (int) $oembed['duration'] : null,
            'cover_path' => $this->download(array_values($candidates), array_values(array_map(strval(...), (array) $provider['cover_hosts']))),
        ];
    }

    /**
     * @param  list<string>  $candidates
     * @param  list<string>  $hosts
     */
    private function download(array $candidates, array $hosts): ?string
    {
        foreach ($candidates as $address) {
            $parts = parse_url($address);

            if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ! in_array(strtolower((string) ($parts['host'] ?? '')), $hosts, true)) {
                continue;
            }

            try {
                $response = Http::timeout(config()->integer('videos.http_timeout'))->get($address);
            } catch (Throwable) {
                continue;
            }

            $body = $response->successful() ? $response->body() : '';

            if ($body === '' || strlen($body) > config()->integer('videos.cover_max_bytes')) {
                continue;
            }

            $path = tempnam(sys_get_temp_dir(), 'video-cover-');

            if ($path === false || file_put_contents($path, $body) === false) {
                continue;
            }

            if (! in_array((string) new \finfo(FILEINFO_MIME_TYPE)->file($path), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                @unlink($path);

                continue;
            }

            return $path;
        }

        return null;
    }
}

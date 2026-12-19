<?php

declare(strict_types=1);

namespace App\Services\Video;

use App\Enums\VideoSourceKind;

/**
 * Reads a pasted video address (spec 110): YouTube (watch, youtu.be, shorts, embed, live), Vimeo (the page, the player and the
 * private-link form), Dailymotion (video, dai.ly) or a direct https address of an .mp4/.webm file. An address that is none of these
 * is not a video link. Hosts and id shapes come from `config/videos.php`; nothing is fetched here.
 */
final class VideoLinks
{
    public function parse(string $address): ?VideoLink
    {
        $address = trim($address);
        $parts = parse_url($address);

        if ($address === '' || ! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        $path = (string) ($parts['path'] ?? '');
        parse_str((string) ($parts['query'] ?? ''), $query);

        foreach (config()->array('videos.providers') as $name => $provider) {
            if (! in_array($host, (array) $provider['hosts'], true)) {
                continue;
            }

            $source = VideoSourceKind::from((string) $name);
            $found = match ($source) {
                VideoSourceKind::Youtube => $this->youtube($host, $path, $query),
                VideoSourceKind::Vimeo => $this->vimeo($path),
                VideoSourceKind::Dailymotion => $this->dailymotion($host, $path),
                default => null,
            };

            if ($found === null || preg_match((string) $provider['id'], $found[0]) !== 1) {
                return null;
            }

            return new VideoLink($source, $found[0], $found[1], $address);
        }

        return $this->direct($path) ? new VideoLink(VideoSourceKind::Link, null, null, $address) : null;
    }

    /**
     * @param  array<array-key, mixed>  $query
     * @return array{string, null}|null
     */
    private function youtube(string $host, string $path, array $query): ?array
    {
        if ($host === 'youtu.be') {
            return [ltrim($path, '/') === '' ? '' : explode('/', ltrim($path, '/'))[0], null];
        }

        if ($path === '/watch') {
            return is_string($query['v'] ?? null) ? [$query['v'], null] : null;
        }

        if (preg_match('#^/(?:shorts|embed|live|v)/([^/?]+)#', $path, $matches) === 1) {
            return [$matches[1], null];
        }

        return null;
    }

    /**
     * @return array{string, string|null}|null
     */
    private function vimeo(string $path): ?array
    {
        if (preg_match('#^(?:/video)?/(\d+)(?:/([a-f0-9]{8,16}))?/?$#', $path, $matches) === 1) {
            return [$matches[1], $matches[2] ?? null];
        }

        return null;
    }

    /**
     * @return array{string, null}|null
     */
    private function dailymotion(string $host, string $path): ?array
    {
        if ($host === 'dai.ly') {
            return [ltrim($path, '/'), null];
        }

        return preg_match('#^/(?:embed/)?video/([A-Za-z0-9]+)#', $path, $matches) === 1 ? [$matches[1], null] : null;
    }

    private function direct(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), config()->array('videos.direct_extensions'), true);
    }
}

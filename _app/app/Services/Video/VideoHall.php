<?php

declare(strict_types=1);

namespace App\Services\Video;

use App\Data\Media\ResponsiveImage;
use App\Enums\VideoSourceKind;
use App\Models\Media;
use App\Models\Video;
use App\Models\VideoTranslation;
use App\Services\Media\ResponsiveImages;

/**
 * The videos of the video page as the page, its mirror and its structured data show them (spec 110): the published videos that have
 * a title in the language, the featured one first, then the panel's order. A video plays from a file (the library's or a direct address)
 * in the page's own video element, or from a provider's player that is built only when the visitor presses the cover.
 *
 * @phpstan-type Item array{id: string, title: string, description: string|null, transcript: string|null, source: string, embed: string|null, file: string|null, mime: string|null, watch: string, cover: ResponsiveImage|null, coverUrl: string|null, seconds: int|null, time: string|null, iso: string|null, published: string|null, featured: bool}
 */
final readonly class VideoHall
{
    public function __construct(private ResponsiveImages $images) {}

    /**
     * @return list<Item>
     */
    public function for(string $locale): array
    {
        $videos = Video::query()->published()->withTranslationIn($locale)->with(['media', 'poster'])
            ->whereHas('translations', static fn ($query) => $query->where('locale', $locale)->where('title', '!=', ''))
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id')
            ->get();
        $items = [];

        foreach ($videos as $video) {
            $text = $video->translation($locale);

            if ($text instanceof VideoTranslation) {
                $items[] = $this->item($video, $text);
            }
        }

        return $items;
    }

    /**
     * @return Item
     */
    private function item(Video $video, VideoTranslation $text): array
    {
        $cover = $video->poster instanceof Media ? $this->images->for($video->poster) : null;
        $file = $this->fileOf($video);

        return [
            'id' => $video->public_id,
            'title' => $text->title,
            'description' => $this->filled($text->description),
            'transcript' => $this->filled($text->transcript),
            'source' => $video->source->value,
            'embed' => $video->source->isEmbed() ? $this->embed($video) : null,
            'file' => $file,
            'mime' => $file === null ? null : ($video->media instanceof Media ? $video->media->mime_type : (str_ends_with(strtolower((string) parse_url($file, PHP_URL_PATH)), '.webm') ? 'video/webm' : 'video/mp4')),
            'watch' => $this->watch($video, $file),
            'cover' => $cover,
            'coverUrl' => $video->poster instanceof Media ? url($video->poster->getUrl()) : null,
            'seconds' => $video->duration_seconds,
            'time' => $video->duration_seconds === null ? null : $this->clock($video->duration_seconds),
            'iso' => $video->duration_seconds === null ? null : $this->iso($video->duration_seconds),
            'published' => $video->published_at?->toIso8601String(),
            'featured' => $video->is_featured,
        ];
    }

    private function fileOf(Video $video): ?string
    {
        if ($video->source === VideoSourceKind::Library && $video->media instanceof Media) {
            return url($video->media->getUrl());
        }

        return $video->source === VideoSourceKind::Link ? $video->source_url : null;
    }

    private function embed(Video $video): string
    {
        $provider = config()->array('videos.providers.'.$video->source->value);
        $address = str_replace('{id}', (string) $video->external_id, (string) $provider['embed']);

        return $video->external_hash !== null && $video->source === VideoSourceKind::Vimeo ? $address.'&h='.$video->external_hash : $address;
    }

    private function watch(Video $video, ?string $file): string
    {
        if ($file !== null) {
            return $file;
        }

        $provider = config()->array('videos.providers.'.$video->source->value);
        $address = str_replace('{id}', (string) $video->external_id, (string) $provider['watch']);

        return $video->external_hash !== null && $video->source === VideoSourceKind::Vimeo ? $address.'/'.$video->external_hash : $address;
    }

    private function filled(?string $text): ?string
    {
        return $text !== null && trim($text) !== '' ? trim($text) : null;
    }

    private function clock(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $rest = str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);

        return $hours > 0 ? $hours.':'.str_pad((string) $minutes, 2, '0', STR_PAD_LEFT).':'.$rest : $minutes.':'.$rest;
    }

    private function iso(int $seconds): string
    {
        return 'PT'.($seconds >= 3600 ? intdiv($seconds, 3600).'H' : '').($seconds % 3600 >= 60 ? intdiv($seconds % 3600, 60).'M' : '').($seconds % 60).'S';
    }
}

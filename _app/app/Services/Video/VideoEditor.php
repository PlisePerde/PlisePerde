<?php

declare(strict_types=1);

namespace App\Services\Video;

use App\Enums\PublicationStatus;
use App\Enums\VideoSourceKind;
use App\Exceptions\Video\VideoException;
use App\Models\Media;
use App\Models\User;
use App\Models\Video;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use App\Services\Media\LibraryUpload;
use App\Services\Media\MediaFolders;
use App\Services\Media\MediaPicker;
use App\Services\Media\MediaUsage;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Saves a video of the video page with its per-language texts in one transaction (spec 110). A provider address is read once, here: its
 * id is kept, its title, length and cover are taken when the form left them empty, and the cover goes to the media library's video folder
 * so the page never shows a provider's picture. A video of the library takes its cover and length from the file. Only one video is the
 * featured one, and a video is published only with a title in at least one language.
 */
final readonly class VideoEditor
{
    public function __construct(
        private Locales $locales,
        private AuditLogger $audit,
        private VideoLinks $links,
        private VideoMetadata $metadata,
        private MediaPicker $picker,
        private MediaUsage $usage,
        private LibraryUpload $upload,
        private MediaFolders $folders,
    ) {}

    /**
     * @param  array<string, mixed>  $data  source_kind (library|link), media_id, source_url, poster_media_id, duration_seconds, status, published_at, is_featured, sort_order and translations[locale] = title, description, transcript
     *
     * @throws VideoException
     */
    public function save(?Video $video, array $data, User $actor): Video
    {
        $translations = $this->filled((array) ($data['translations'] ?? []));
        $status = PublicationStatus::tryFrom((string) ($data['status'] ?? '')) ?? PublicationStatus::Draft;

        if ($status === PublicationStatus::Published && $translations === []) {
            throw VideoException::titleRequired();
        }

        $source = $this->source($data, $video);
        $poster = is_numeric($data['poster_media_id'] ?? null) ? (int) $data['poster_media_id'] : null;
        $seconds = is_numeric($data['duration_seconds'] ?? null) && (int) $data['duration_seconds'] > 0 ? (int) $data['duration_seconds'] : null;
        $title = null;

        if ($source['kind']->isEmbed() && $source['link'] instanceof VideoLink && ($poster === null || $seconds === null || $translations === [])) {
            $read = $this->metadata->for($source['link']);
            $seconds ??= $read['duration_seconds'];
            $title = $read['title'];

            if ($poster === null && $read['cover_path'] !== null) {
                $poster = $this->keepCover($read['cover_path'], $title, $actor);
            }
        }

        if ($source['media'] instanceof Media) {
            $poster ??= $source['media']->videoPosterId();
            $seconds ??= $source['media']->videoSeconds();
        }

        if ($translations === [] && $title !== null) {
            $translations = [$this->locales->default()->code => ['title' => $title]];
        }

        $kept = $video instanceof Video ? $video->published_at : null;
        $saved = DB::transaction(function () use ($video, $data, $source, $poster, $seconds, $status, $translations, $kept): Video {
            $values = [
                'source' => $source['kind'], 'media_id' => $source['media']?->id, 'source_url' => $source['link']?->url,
                'external_id' => $source['link']?->id, 'external_hash' => $source['link']?->hash,
                'poster_media_id' => $poster, 'duration_seconds' => $seconds, 'status' => $status,
                'published_at' => $status === PublicationStatus::Published ? ($data['published_at'] ?? $kept ?? now()) : ($data['published_at'] ?? null),
                'is_featured' => (bool) ($data['is_featured'] ?? false), 'sort_order' => max(0, (int) ($data['sort_order'] ?? 0)),
            ];
            $video instanceof Video ? $video->update($values) : $video = Video::query()->create($values);

            if ($video->is_featured) {
                Video::query()->whereKeyNot($video->id)->where('is_featured', true)->update(['is_featured' => false]);
            }

            foreach ($translations as $locale => $row) {
                $video->setTranslation($locale, [
                    'title' => trim(strip_tags((string) $row['title'])),
                    'description' => $this->text($row['description'] ?? null),
                    'transcript' => $this->text($row['transcript'] ?? null),
                ]);
            }

            // A language whose title was cleared is no longer shown.
            foreach (array_diff($this->locales->codes(), array_keys($translations)) as $locale) {
                $video->removeTranslation($locale);
            }

            return $video;
        });

        $this->usage->sync($saved, 'media_id', $saved->media_id === null ? [] : [$saved->media_id]);
        $this->usage->sync($saved, 'poster_media_id', $saved->poster_media_id === null ? [] : [$saved->poster_media_id]);
        $this->audit->record('content', 'video_saved', 'Video saved', ['video' => $saved->public_id, 'source' => $saved->source->value, 'status' => $saved->status->value, 'featured' => $saved->is_featured], $saved, $actor);

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{kind: VideoSourceKind, media: Media|null, link: VideoLink|null}
     *
     * @throws VideoException
     */
    private function source(array $data, ?Video $video): array
    {
        if (($data['source_kind'] ?? 'library') === 'library') {
            $id = is_numeric($data['media_id'] ?? null) ? (int) $data['media_id'] : null;

            if ($id === null) {
                throw VideoException::fileRequired();
            }

            $media = $this->picker->acceptsVideo($id) ? Media::query()->find($id) : null;

            return $media instanceof Media ? ['kind' => VideoSourceKind::Library, 'media' => $media, 'link' => null] : throw VideoException::notAVideo();
        }

        $link = $this->links->parse(trim((string) ($data['source_url'] ?? '')));

        if (! $link instanceof VideoLink) {
            throw VideoException::badLink();
        }

        $same = Video::query()->where('source', $link->source->value)->when($video instanceof Video, static fn ($query) => $query->whereKeyNot($video?->id));
        $same = $link->id !== null ? $same->where('external_id', $link->id) : $same->where('source_url', $link->url);

        if ($same->exists()) {
            throw VideoException::duplicate();
        }

        return ['kind' => $link->source, 'media' => null, 'link' => $link];
    }

    private function keepCover(string $path, ?string $title, User $actor): ?int
    {
        try {
            $folder = $this->folders->root(config()->string('videos.cover_folder'))->id;

            return $this->upload->store($path, $actor->id, $folder, null, null, ($title ?? 'Video').' Kapak')->id;
        } catch (Throwable) {
            return null;
        } finally {
            @unlink($path);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     * @return array<string, array<string, mixed>>
     */
    private function filled(array $translations): array
    {
        $active = $this->locales->codes();

        return array_filter($translations, static fn (array $row, string $locale): bool => in_array($locale, $active, true) && trim(strip_tags((string) ($row['title'] ?? ''))) !== '', ARRAY_FILTER_USE_BOTH);
    }

    private function text(mixed $value): ?string
    {
        $text = is_string($value) ? trim(strip_tags($value)) : '';

        return $text === '' ? null : $text;
    }
}

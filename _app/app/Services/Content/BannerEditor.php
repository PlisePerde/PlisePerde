<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\BannerException;
use App\Models\Banner;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Saves a campaign area with its per-language texts in one transaction. The schedule must run forward and every button link
 * must be a site path or an https address (LinkTarget); a text is kept only when it has a title.
 */
final readonly class BannerEditor
{
    public function __construct(private Locales $locales, private AuditLogger $audit, private InternalLinks $links) {}

    /**
     * @param  array<string, mixed>  $data  is_active, starts_at, ends_at, sort_order and translations[locale] = eyebrow, title, body, primary_label, primary_url, secondary_label, secondary_url, image_alt, is_ready
     *
     * @throws BannerException
     */
    public function save(?Banner $banner, array $data, User $actor): Banner
    {
        $starts = $this->moment($data['starts_at'] ?? null);
        $ends = $this->moment($data['ends_at'] ?? null);

        if ($starts instanceof CarbonInterface && $ends instanceof CarbonInterface && ! $ends->greaterThan($starts)) {
            throw BannerException::badPeriod();
        }

        $translations = $this->filled((array) ($data['translations'] ?? []));

        foreach ($translations as $locale => $row) {
            foreach (['primary_url', 'secondary_url'] as $column) {
                $link = $this->text($row[$column] ?? null);

                if ($link === null) {
                    continue;
                }

                $link = $this->links->canonical($link, $locale);

                if (! LinkTarget::isValid($link)) {
                    throw BannerException::badLink($locale);
                }

                $translations[$locale][$column] = $link;
            }
        }

        $emptied = app(EmptiedLanguages::class)->among((array) ($data['translations'] ?? []));
        $default = $this->locales->default()->code;

        if ($banner instanceof Banner && in_array($default, $emptied, true) && $banner->hasTranslation($default)) {
            throw BannerException::titleRequired($default);
        }

        $changedTexts = [];
        $saved = DB::transaction(function () use ($banner, $data, $starts, $ends, $translations, $emptied, &$changedTexts): Banner {
            $values = ['is_active' => (bool) ($data['is_active'] ?? true), 'starts_at' => $starts, 'ends_at' => $ends, 'sort_order' => max(0, (int) ($data['sort_order'] ?? 0))];

            if (array_key_exists('video_path', $data)) {
                // Only a file the upload put under the content folder is kept; anything else clears the video.
                $video = is_string($data['video_path']) ? $data['video_path'] : '';
                $values['video_path'] = preg_match('#^'.FileBlocks::FOLDER.'/[A-Za-z0-9._-]+\.(mp4|webm)$#', $video) === 1 ? $video : null;
            }

            if ($banner instanceof Banner) {
                $banner->update($values);
            } else {
                $banner = Banner::query()->create($values + ['placement_key' => Banner::HOME_CAMPAIGN]);
            }

            foreach ($translations as $locale => $row) {
                $translation = $banner->setTranslation($locale, [
                    'eyebrow' => $this->text($row['eyebrow'] ?? null), 'title' => trim(strip_tags((string) $row['title'])), 'body' => $this->text($row['body'] ?? null),
                    'primary_label' => $this->text($row['primary_label'] ?? null), 'primary_url' => $this->link($row['primary_url'] ?? null),
                    'secondary_label' => $this->text($row['secondary_label'] ?? null), 'secondary_url' => $this->link($row['secondary_url'] ?? null),
                    'image_alt' => $this->text($row['image_alt'] ?? null), 'is_ready' => (bool) ($row['is_ready'] ?? false),
                ]);
                $fields = $translation->wasRecentlyCreated ? ['created'] : array_values(array_diff(array_keys($translation->getChanges()), ['updated_at']));

                if ($fields !== []) {
                    $changedTexts[$locale] = $fields;
                }
            }

            // A language whose title was cleared is no longer shown (the old text must not stay live).
            foreach ($emptied as $locale) {
                $banner->removeTranslation($locale);
            }

            return $banner;
        });

        $this->audit->record('content', 'banner_saved', 'Banner saved', ['banner' => $saved->public_id, 'active' => $saved->is_active, 'changed_texts' => $changedTexts, 'emptied' => $emptied], $saved, $actor);

        return $saved;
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

    private function link(mixed $value): ?string
    {
        $link = $this->text($value);

        return $link === null ? null : LinkTarget::normalise($link);
    }

    private function moment(mixed $value): ?CarbonInterface
    {
        return $value instanceof CarbonInterface ? $value : (is_string($value) && $value !== '' ? now()->parse($value) : null);
    }
}

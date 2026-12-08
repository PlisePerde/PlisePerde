<?php

declare(strict_types=1);

namespace App\Services\Messaging\Templates;

use App\Exceptions\Messaging\InvalidTemplateTextException;
use App\Models\NotificationTemplateVersion;
use App\Services\Messaging\NotificationTemplates;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The text staff add to an e-mail template, one saved version per change and language (CK-028). The newest version of a
 * template and language is the one in use; a version without a body is a return to the default (no added text), so the
 * history keeps every state a template has been in and any of them can be brought back.
 */
final readonly class TemplateTexts
{
    public function __construct(private NotificationTemplates $templates, private TemplateVariables $variables) {}

    public function latest(string $key, string $locale): ?NotificationTemplateVersion
    {
        return NotificationTemplateVersion::query()->where('template_key', $key)->where('locale', $locale)->orderByDesc('version_no')->first();
    }

    /**
     * The HTML in use: null while the template runs on its default text.
     */
    public function active(string $key, string $locale): ?string
    {
        $body = $this->latest($key, $locale)?->body_html;

        return $body === null || trim($body) === '' ? null : $body;
    }

    /**
     * @return int|null the version in use; null for the default text
     */
    public function activeVersion(string $key, string $locale): ?int
    {
        $latest = $this->latest($key, $locale);

        return ! $latest instanceof NotificationTemplateVersion || $latest->body_html === null || trim($latest->body_html) === '' ? null : $latest->version_no;
    }

    /**
     * @return Collection<int, NotificationTemplateVersion> newest first
     */
    public function history(string $key, string $locale): Collection
    {
        return NotificationTemplateVersion::query()->with('author')->where('template_key', $key)->where('locale', $locale)->orderByDesc('version_no')->limit(config()->integer('notification_limits.staff_text_history_limit'))->get();
    }

    /**
     * Checks a text without saving it: the same refusals as {@see self::save()}.
     *
     * @throws InvalidTemplateTextException
     */
    public function assertValid(string $key, ?string $html): void
    {
        if (! $this->templates->isTextEditable($key)) {
            throw InvalidTemplateTextException::notEditable($key);
        }

        $limit = config()->integer('notification_limits.staff_text_max_length');

        if (mb_strlen((string) $html) > $limit) {
            throw InvalidTemplateTextException::tooLong($limit);
        }

        $unknown = $this->variables->unknown((string) $html, $this->variables->names($key));

        if ($unknown !== []) {
            throw InvalidTemplateTextException::unknownVariables($unknown);
        }
    }

    /**
     * Saves a new version; an empty text is the return to the default.
     *
     * @throws InvalidTemplateTextException
     */
    public function save(string $key, string $locale, ?string $html, ?int $userId): NotificationTemplateVersion
    {
        $body = $html === null || trim(strip_tags($html)) === '' ? null : $this->clean($html);
        $this->assertValid($key, $body);

        return DB::transaction(function () use ($key, $locale, $body, $userId): NotificationTemplateVersion {
            $next = ((int) NotificationTemplateVersion::query()->where('template_key', $key)->where('locale', $locale)->lockForUpdate()->max('version_no')) + 1;

            return NotificationTemplateVersion::query()->create(['template_key' => $key, 'locale' => $locale, 'version_no' => $next, 'body_html' => $body, 'changed_by' => $userId]);
        });
    }

    /**
     * Brings an older version back as a new one, so the history only grows.
     *
     * @throws InvalidTemplateTextException
     */
    public function restore(NotificationTemplateVersion $version, ?int $userId): NotificationTemplateVersion
    {
        return $this->save($version->template_key, $version->locale, $version->body_html, $userId);
    }

    private function clean(string $html): string
    {
        return RichContentRenderer::make($html)->toHtml();
    }
}

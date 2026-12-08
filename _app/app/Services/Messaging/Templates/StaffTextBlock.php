<?php

declare(strict_types=1);

namespace App\Services\Messaging\Templates;

use App\Services\Content\RichText;
use Closure;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * The text staff added to a template, as it goes into one message (CK-028): after the fixed content of the mail and before its
 * footer, in the message's own language. The order summary, price table, legal text and buttons are written by code and are
 * not part of it, so they cannot be edited away. A text that cannot be built never stops the mail: the mail goes without it.
 */
final class StaffTextBlock
{
    /** Inline styles of the tags the editor can produce; an e-mail client keeps no style sheet. */
    private const array TAG_STYLES = [
        '<p>' => '<p style="margin:0 0 12px;font-size:15px;line-height:1.6">',
        '<h2>' => '<h2 style="margin:16px 0 8px;font-size:18px;line-height:1.3">',
        '<h3>' => '<h3 style="margin:16px 0 8px;font-size:16px;line-height:1.3">',
        '<ul>' => '<ul style="margin:0 0 12px;padding-left:20px;font-size:15px;line-height:1.6">',
        '<ol>' => '<ol style="margin:0 0 12px;padding-left:20px;font-size:15px;line-height:1.6">',
        '<blockquote>' => '<blockquote style="margin:0 0 12px;padding-left:12px;border-left:3px solid #a3a3a3;font-size:15px;line-height:1.6">',
        '<table>' => '<table style="margin:0 0 12px;border-collapse:collapse;font-size:14px">',
        '<th>' => '<th style="border:1px solid #a3a3a3;padding:4px 8px;text-align:left">',
        '<td>' => '<td style="border:1px solid #a3a3a3;padding:4px 8px">',
    ];

    private ?string $html = null;

    private ?string $draft = null;

    private bool $drafting = false;

    public function __construct(private readonly TemplateTexts $texts, private readonly TemplateVariables $variables) {}

    /**
     * Readies the HTML block of the message that is being built; the layout prints it.
     *
     * @param  array<string, mixed>  $data  the values of the message
     */
    public function prime(?string $key, string $locale, array $data): void
    {
        $this->html = $key === null ? null : $this->htmlFor($key, $locale, $data);
    }

    public function html(): HtmlString
    {
        return new HtmlString($this->html ?? '');
    }

    public function clear(): void
    {
        $this->html = null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function htmlFor(string $key, string $locale, array $data): ?string
    {
        $html = $this->rendered($key, $locale, $data);

        return $html === null ? null : '<div class="m-text" data-staff-text style="margin:16px 0 0">'.strtr($html, self::TAG_STYLES).'</div>';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function plainFor(string $key, string $locale, array $data): ?string
    {
        $html = $this->rendered($key, $locale, $data);
        $text = $html === null ? '' : RichText::plain($html, true);

        return $text === '' ? null : $text;
    }

    /**
     * The saved or draft text with its variables filled in and cleaned by the editor's own sanitizer; null when there is nothing to show.
     *
     * @param  array<string, mixed>  $data
     */
    private function rendered(string $key, string $locale, array $data): ?string
    {
        // The staff text is an optional addition: when it cannot be read (e.g. the database is gone while a backup alert leaves, Q-40) the message still goes out without it.
        $body = rescue(fn (): ?string => $this->bodyOf($key, $locale));

        if ($body === null) {
            return null;
        }

        try {
            $values = $this->variables->values($key, $data);
            $html = RichContentRenderer::make($this->variables->fillLiterals($body, $values))->mergeTags($values)->linkProtocols(['http', 'https', 'mailto', 'tel'])->toHtml();
            // The filled-in tag is plain text in the mail: its editor wrapper goes.
            $html = (string) preg_replace('~<span data-type="(?:mergeTag|rawHtmlMergeTag)"[^>]*>(.*?)</span>~su', '$1', $html);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        return trim(strip_tags($html)) === '' ? null : $html;
    }

    /**
     * Runs a callback in which the template shows a draft instead of the saved text (the editor's live preview).
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function withDraft(?string $draft, Closure $callback): mixed
    {
        $previous = [$this->draft, $this->drafting];
        $this->draft = $draft;
        $this->drafting = true;

        try {
            return $callback();
        } finally {
            [$this->draft, $this->drafting] = $previous;
        }
    }

    private function bodyOf(string $key, string $locale): ?string
    {
        $body = $this->drafting ? $this->draft : $this->texts->active($key, $locale);

        return $body === null || trim($body) === '' ? null : $body;
    }
}

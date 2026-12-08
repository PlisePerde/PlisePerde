<?php

declare(strict_types=1);

namespace App\Services\Messaging\Templates;

use App\Models\Order;
use App\Services\Messaging\NotificationTemplates;
use Illuminate\Support\Str;

/**
 * What the preview of an e-mail template shows (CK-028): the HTML in light or dark colours, what a mail client lists in the
 * inbox (subject and the hidden first words), with invented data, a real order, or the text the editor has not saved yet.
 */
final readonly class TemplatePreview
{
    private const string DARK_RULE = '@media (prefers-color-scheme: dark)';

    public function __construct(private NotificationTemplates $catalog, private StaffTextBlock $block) {}

    /**
     * @param  string|null  $draft  the editor's unsaved text; null shows the saved one
     * @return array{html: string, subject: string, preheader: string}
     */
    public function render(string $key, string $locale, bool $dark = false, ?string $draft = null, ?Order $order = null): array
    {
        $build = fn (): array => $this->catalog->withOrder($order, fn (): array => $this->build($key, $locale));
        $page = $draft === null ? $build() : $this->block->withDraft($draft, $build);

        return ['html' => $dark ? str_replace(self::DARK_RULE, '@media all', $page['html']) : $page['html'], 'subject' => $page['subject'], 'preheader' => $page['preheader']];
    }

    /**
     * The most recent order, for the preview that shows a real one.
     */
    public function latestOrder(): ?Order
    {
        return Order::query()->orderByDesc('id')->first();
    }

    /**
     * @return array{html: string, subject: string, preheader: string}
     */
    private function build(string $key, string $locale): array
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $mailable = $this->catalog->make($key, $locale);
            $html = $mailable->render();
            $subject = $mailable->subject !== '' ? $mailable->subject : (string) (method_exists($mailable, 'envelope') ? $mailable->envelope()->subject : '');
        } finally {
            app()->setLocale($previous);
        }

        $preheader = preg_match('~data-preheader>(.*?)</div>~su', $html, $match) === 1 ? html_entity_decode(trim($match[1]), ENT_QUOTES | ENT_HTML5) : '';

        return ['html' => $html, 'subject' => $subject, 'preheader' => Str::limit($preheader, 120)];
    }
}

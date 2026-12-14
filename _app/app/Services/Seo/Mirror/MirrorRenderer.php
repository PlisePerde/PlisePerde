<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Services\Routing\ContentUrl;
use App\Services\Seo\BusinessInfo;
use App\Services\Seo\MarkdownEscape;
use App\Settings\GeneralSettings;

/**
 * Renders one Markdown mirror template (`resources/views/mirror/*.blade.php`, AI-06) in the page's language and tidies the blank
 * lines Blade leaves behind. Every template ends with the same contact block (AI-25).
 */
final readonly class MirrorRenderer
{
    public function __construct(private BusinessInfo $business) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function render(string $template, string $locale, array $data): string
    {
        return $this->inLocale($locale, function () use ($template, $locale, $data): string {
            $view = match ($template) {
                'article' => view('mirror.article'),
                'category' => view('mirror.category'),
                'home' => view('mirror.home'),
                'product' => view('mirror.product'),
                'sections' => view('mirror.sections'),
                default => throw new \InvalidArgumentException('Unknown mirror template '.$template),
            };
            // A page with no parent page (the blog list, the contact page, the sitemap) has a two-step path: the home page and itself.
            $data += ['trail' => $template === 'sections' ? '['.app(GeneralSettings::class)->brand_name.']('.app(ContentUrl::class)->absolute('', $locale).') › '.(string) ($data['title'] ?? '') : ''];
            $text = $view->with(['faq' => [], 'withContact' => true, ...$data, 'contact' => $this->business->lines($locale)])->render();

            // The files hold no HTML: a tag typed into a title or a setting stays literal text.
            return trim((string) preg_replace('/\n{3,}/', "\n\n", MarkdownEscape::html(str_replace("\r\n", "\n", $text))))."\n";
        });
    }

    /**
     * llms-full.txt builds mirrors of every language in one run, and the shared texts (specifications, sizes, hours) read the
     * application language, so it is switched for the render only.
     *
     * @template T
     *
     * @param  \Closure(): T  $build
     * @return T
     */
    public function inLocale(string $locale, \Closure $build): mixed
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            return $build();
        } finally {
            app()->setLocale($previous);
        }
    }
}

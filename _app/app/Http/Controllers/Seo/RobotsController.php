<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Seo\ContentSignals;
use App\Services\Seo\CrawlEnvironment;
use App\Services\Seo\DocumentCache;
use App\Services\Seo\DocumentResponse;
use App\Services\Seo\RobotsDisallowPaths;
use App\Services\Seo\SitemapBuilder;
use App\Settings\AiBotSettings;
use App\Settings\GeneralSettings;
use App\Settings\IntegrationSettings;
use Illuminate\Http\Response;

/**
 * robots.txt: private flows are disallowed, the admin path is never mentioned (PM-11, SR-12). Every AI bot gets its own
 * group because a bot that matches a named group ignores the `*` group (RFC 9309): an allowed bot repeats every private
 * path (AI-19), a switched-off bot blocks everything (AI-20).
 */
final readonly class RobotsController
{
    private const string TYPE = 'text/plain; charset=UTF-8';

    public function __construct(private GeneralSettings $general, private AiBotSettings $aiBots, private ContentSignals $signals, private RobotsDisallowPaths $disallowed, private DocumentCache $cache, private IntegrationSettings $integrations, private SitemapBuilder $sitemaps) {}

    public function __invoke(): Response
    {
        if (! CrawlEnvironment::isCrawlable()) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => self::TYPE]);
        }

        // Kept per content version: a changed language, setting or AI bot rule bumps the version (sitemap-robots.md §2 step 9).
        return DocumentResponse::make($this->cache->remember('robots', fn (): array => ['body' => $this->render(), 'modified' => null]), self::TYPE);
    }

    private function render(): string
    {
        $paths = array_map(static fn (mixed $path): string => 'Disallow: '.$path, $this->disallowed->all());

        // The open read-only API is allowed inside the otherwise closed /api/ (the longer rule wins, RFC 9309; API-06).
        if ($this->integrations->public_api_enabled) {
            $paths = ['Allow: /api/v1/', ...$paths];
        }
        $lines = ['User-agent: *', ...($this->signals->isEnabled() ? [$this->signals->line()] : []), ...$paths];

        foreach (config()->array('ai_bots.bots') as $bot) {
            $name = (string) $bot['name'];
            $lines[] = '';
            $lines[] = 'User-agent: '.$name;
            $lines = [...$lines, ...(($this->aiBots->rules[$name] ?? 'allow') === 'disallow' ? ['Disallow: /'] : $paths)];
        }

        $lines[] = '';

        foreach ($this->sitemaps->languages() as $locale) {
            $lines[] = 'Sitemap: '.rtrim($this->general->site_url, '/').($locale === config()->string('store_pages.default_locale') ? '' : '/'.$locale).'/sitemap.xml';
        }

        return implode("\n", $lines)."\n";
    }
}

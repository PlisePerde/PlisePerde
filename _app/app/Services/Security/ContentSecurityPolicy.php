<?php

declare(strict_types=1);

namespace App\Services\Security;

/**
 * Builds the Content-Security-Policy header value for the storefront and panel profiles (security.md §3). The panel profile keeps
 * `style-src 'unsafe-inline'` and, while configured, `unsafe-eval` because Filament and Livewire need them; that exception and its
 * reasons are recorded in ADR 0076 and docs/02-architecture/security.md, the storefront profile stays nonce-only for styles.
 */
final readonly class ContentSecurityPolicy
{
    public function __construct(
        private bool $allowUnsafeEval,
        private string $reportUri,
        private string $reportGroup = 'csp-endpoint',
    ) {}

    /**
     * @param  list<string>  $frameSources  hosts this page may frame; none by default
     * @param  array<string, list<string>>  $extraSources  hosts added per directive, such as the measurement tags that are switched on
     */
    public function storefront(string $nonce, array $frameSources = [], array $extraSources = []): string
    {
        $frames = [...$frameSources, ...($extraSources['frame-src'] ?? [])];

        // Media falls back to the page's own origin; a directive is written only for a page that plays a file from another host.
        $media = ($extraSources['media-src'] ?? []) === [] ? [] : ['media-src' => ["'self'", ...$extraSources['media-src']]];

        // Style attributes follow style-src (none allowed); the directive is written only while a tag that needs them is switched on.
        $styleAttributes = ($extraSources['style-src-attr'] ?? []) === [] ? [] : ['style-src-attr' => $extraSources['style-src-attr']];

        return $this->compile([
            'default-src' => ["'self'"],
            'script-src' => [...$this->scriptSources($nonce), ...($extraSources['script-src'] ?? [])],
            'style-src' => ["'self'", "'nonce-$nonce'", ...($extraSources['style-src'] ?? [])],
            ...$styleAttributes,
            'img-src' => ["'self'", 'data:', ...$this->socialImageHosts(), ...($extraSources['img-src'] ?? [])],
            'font-src' => ["'self'", ...($extraSources['font-src'] ?? [])],
            'connect-src' => ["'self'", ...($extraSources['connect-src'] ?? [])],
            'frame-src' => $frames === [] ? ["'none'"] : $frames,
            ...$media,
            'frame-ancestors' => ["'none'"],
            'form-action' => ["'self'"],
            'base-uri' => ["'self'"],
            'object-src' => ["'none'"],
        ]);
    }

    /**
     * Value of the Reporting-Endpoints header that names the group the `report-to` directive points at.
     */
    public function reportingEndpoints(): string
    {
        return $this->reportGroup.'="'.$this->reportUri.'"';
    }

    /**
     * @param  array<string, list<string>>  $extraSources  hosts a switched-on check needs on this page (the Turnstile widget)
     */
    public function panel(string $nonce, array $extraSources = []): string
    {
        $directives = [
            'default-src' => ["'self'"],
            'script-src' => $this->scriptSources($nonce),
            'style-src' => ["'self'", "'unsafe-inline'"],
            'img-src' => ["'self'", 'data:', 'blob:'],
            'font-src' => ["'self'", 'data:'],
            'connect-src' => ["'self'"],
            'frame-src' => ["'none'"],
            'frame-ancestors' => ["'none'"],
            'form-action' => ["'self'"],
            'base-uri' => ["'self'"],
            'object-src' => ["'none'"],
        ];

        foreach ($extraSources as $directive => $hosts) {
            $sources = array_values(array_diff($directives[$directive] ?? [], ["'none'"]));
            $directives[$directive] = [...$sources, ...$hosts];
        }

        return $this->compile($directives);
    }

    /**
     * Hosts the social feed images are served from (config/social_feed.php).
     *
     * @return list<string>
     */
    private function socialImageHosts(): array
    {
        return array_values(array_map(strval(...), config()->array('social_feed.image_hosts')));
    }

    /**
     * @return list<string>
     */
    private function scriptSources(string $nonce): array
    {
        $sources = ["'self'", "'nonce-$nonce'"];

        if ($this->allowUnsafeEval) {
            $sources[] = "'unsafe-eval'";
        }

        return $sources;
    }

    /**
     * @param  array<string, list<string>>  $directives
     */
    private function compile(array $directives): string
    {
        $parts = [];

        foreach ($directives as $name => $sources) {
            $parts[] = $name.' '.implode(' ', $sources);
        }

        // A browser ignores this directive in a report-only policy and logs an error on every page, so only the enforced one carries it.
        if (config()->boolean('security.csp_enforce')) {
            $parts[] = 'upgrade-insecure-requests';
        }

        // `report-uri` is the older way, `report-to` the Reporting API one (group named in the Reporting-Endpoints header); browsers use the newer when both exist.
        $parts[] = 'report-uri '.$this->reportUri;
        $parts[] = 'report-to '.$this->reportGroup;

        return implode('; ', $parts);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Receives CSP violation reports during the Report-Only period and keeps only directive, blocked source (without query) and page path.
 */
final class CspReportController
{
    private const int MAX_REPORTS_PER_REQUEST = 10;

    public function __invoke(Request $request): Response
    {
        $raw = $request->getContent();

        if ($raw === '' || strlen($raw) > config()->integer('security.csp_report_max_bytes')) {
            return response()->noContent();
        }

        $decoded = json_decode($raw, true);

        // The Reporting API sends a list of {type, body} entries (camelCase fields); the older report-uri sends one {"csp-report": {...}}.
        $reports = is_array($decoded) && array_is_list($decoded) ? array_column(array_filter($decoded, static fn (mixed $entry): bool => is_array($entry) && ($entry['type'] ?? null) === 'csp-violation'), 'body') : [is_array($decoded) ? ($decoded['csp-report'] ?? $decoded) : []];

        foreach (array_slice($reports, 0, self::MAX_REPORTS_PER_REQUEST) as $report) {
            if (! is_array($report)) {
                continue;
            }

            $directive = $this->text($report['effectiveDirective'] ?? $report['effective-directive'] ?? $report['violated-directive'] ?? null);
            $blocked = $this->source($report['blockedURL'] ?? $report['blocked-uri'] ?? null);

            if ($directive === null && $blocked === null) {
                continue;
            }

            Log::channel(config()->string('security.csp_report_log_channel'))->notice('csp.violation', [
                'directive' => $directive,
                'blocked' => $blocked,
                'path' => $this->path($report['documentURL'] ?? $report['document-uri'] ?? null),
            ]);
        }

        return response()->noContent();
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) ? mb_substr($value, 0, 200) : null;
    }

    /**
     * The blocked source without its query and fragment, which can carry tokens or personal data; keywords such as "inline" stay as they are.
     */
    private function source(mixed $value): ?string
    {
        return is_string($value) ? $this->text(strtok(strtok($value, '?') ?: '', '#') ?: null) : null;
    }

    private function path(mixed $value): ?string
    {
        return is_string($value) ? mb_substr((string) parse_url($value, PHP_URL_PATH), 0, 200) : null;
    }
}

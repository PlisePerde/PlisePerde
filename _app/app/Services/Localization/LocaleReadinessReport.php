<?php

declare(strict_types=1);

namespace App\Services\Localization;

/**
 * The same problems that keep a language switched off, in the panel's words and sorted by what has to be done (DE-01).
 */
final readonly class LocaleReadinessReport
{
    public function __construct(private LangAuditor $auditor, private LocaleReadiness $readiness) {}

    /**
     * @return array<'texts'|'configuration'|'addresses', list<string>> every problem, none left out
     */
    public function of(string $code): array
    {
        $texts = [];

        foreach ($this->auditor->findings($code) as $finding) {
            if ($finding->fails() && $code !== app(Locales::class)->default()->code) {
                $texts[] = (string) __('order_ops.readiness.reasons.'.($finding->reason ?? 'other'), ['file' => $finding->context['file'] ?? '', 'key' => $finding->context['key'] ?? '', 'detail' => $finding->message]);
            }
        }

        return [
            'texts' => $texts,
            'configuration' => array_map(static fn (array $gap): string => (string) __('order_ops.readiness.configuration', $gap), $this->readiness->configurationGaps($code)),
            'addresses' => array_map(static fn (string $slug): string => (string) __('order_ops.readiness.address', ['path' => '/'.$code.'/'.$slug.'/']), $this->readiness->collidingSlugs($code)),
        ];
    }

    public function count(string $code): int
    {
        return array_sum(array_map(count(...), $this->of($code)));
    }
}

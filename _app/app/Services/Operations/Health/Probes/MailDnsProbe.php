<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\DnsTxtReader;
use App\Contracts\HealthProbe;
use App\Services\Localization\TurkishText;
use App\Services\Operations\Health\HealthFinding;
use App\Settings\MessagingSettings;
use Illuminate\Support\Facades\Cache;

/**
 * M31: the sender domain must publish SPF and DMARC (and DKIM when a selector is configured), or mail from the shop lands in spam.
 * Production only; the lookup result is cached so the minute-by-minute check does not query DNS every time. A failed lookup is
 * not a finding: it says nothing about the records.
 */
final readonly class MailDnsProbe implements HealthProbe
{
    public const string CACHE_KEY = 'ops.mail_dns.findings';

    public function __construct(private DnsTxtReader $dns, private MessagingSettings $messaging, private TurkishText $text) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        if (! app()->isProduction()) {
            return [];
        }

        $domain = $this->senderDomain();

        if ($domain === null) {
            return [];
        }

        /** @var list<array{string, string}> $rows */
        $rows = Cache::remember(self::CACHE_KEY.'.'.$domain, now()->addHours(config()->integer('ops_alert.mail_dns_cache_hours')), fn (): array => $this->missing($domain));

        return array_map(static fn (array $row): HealthFinding => new HealthFinding($row[0], 'M31', $row[1]), $rows);
    }

    private function senderDomain(): ?string
    {
        $address = trim($this->messaging->mail_from_address);
        $domain = $this->text->lower(substr(strrchr($address, '@') ?: '', 1), 'en');

        return $domain === '' ? null : $domain;
    }

    /**
     * @return list<array{string, string}> severity and message of each record that is absent
     */
    private function missing(string $domain): array
    {
        $missing = [];
        $selector = trim((string) config('ops_alert.dkim_selector'));
        $checks = [
            [HealthFinding::P2, $domain, 'v=spf1', 'SPF'],
            [HealthFinding::P3, '_dmarc.'.$domain, 'v=dmarc1', 'DMARC'],
        ];

        if ($selector !== '') {
            $checks[] = [HealthFinding::P2, $selector.'._domainkey.'.$domain, 'v=dkim1', 'DKIM'];
        }

        foreach ($checks as [$severity, $host, $prefix, $label]) {
            $texts = $this->dns->read($host);

            if ($texts === null) {
                continue;
            }

            $found = array_filter($texts, fn (string $text): bool => str_starts_with($this->text->lower(trim($text), 'en'), $prefix));

            if ($found === []) {
                $missing[] = [$severity, $label.' record is missing for '.$domain.' ('.$host.'): mail from the shop may be rejected or filed as spam.'];
            }
        }

        return $missing;
    }
}

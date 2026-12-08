<?php

declare(strict_types=1);

namespace App\Services\Messaging\Health;

use App\Contracts\DnsTxtReader;
use App\Enums\MessageLogStatus;
use App\Services\Localization\TurkishText;
use App\Services\Messaging\NotificationTemplates;
use App\Settings\MessagingSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The numbers behind the deliverability card of the notification templates (CK-028): whether the sender domain publishes SPF, DKIM
 * and DMARC (asked of the name system, remembered briefly, and replaced by the state the manager recorded when the machine is
 * offline), the bounce and complaint rates of the last days against the alert thresholds, and whether every commercial template
 * carries the one-click unsubscribe header.
 */
final readonly class MailHealth
{
    public const string PASS = 'pass';

    public const string MISSING = 'missing';

    public const string UNKNOWN = 'unknown';

    public function __construct(private DnsTxtReader $dns, private MessagingSettings $settings, private NotificationTemplates $templates, private TurkishText $text) {}

    /**
     * @return array{domain: string|null, dns: array<string, array{state: string, detail: string|null, manual: string|null}>, offline: bool, rates: array<string, mixed>, unsubscribe: array<string, bool>, suppressed: int}
     */
    public function report(): array
    {
        $domain = $this->domain();
        $dns = $domain === null ? [] : $this->dnsChecks($domain);

        return [
            'domain' => $domain,
            'dns' => $dns,
            'offline' => collect($dns)->contains(static fn (array $check): bool => $check['state'] === self::UNKNOWN),
            'rates' => $this->rates(),
            'unsubscribe' => $this->unsubscribeHeaders(),
            'suppressed' => (int) DB::table('suppression_list')->where('channel', 'email')->count(),
        ];
    }

    public function domain(): ?string
    {
        $address = trim($this->settings->mail_from_address);
        $domain = $this->text->lower(substr(strrchr($address, '@') ?: '', 1), 'en');

        return $domain === '' ? null : $domain;
    }

    /**
     * @return array<string, array{state: string, detail: string|null, manual: string|null}>
     */
    private function dnsChecks(string $domain): array
    {
        $dkim = $this->dkim($domain);

        return [
            'spf' => $this->check($domain, 'v=spf1', $this->settings->mail_spf_status),
            'dkim' => $dkim + ['manual' => $this->settings->mail_dkim_status],
            'dmarc' => $this->check('_dmarc.'.$domain, 'v=dmarc1', $this->settings->mail_dmarc_status, true),
        ];
    }

    /**
     * @return array{state: string, detail: string|null, manual: string|null}
     */
    private function check(string $host, string $prefix, ?string $manual, bool $withPolicy = false): array
    {
        $texts = $this->texts($host);

        if ($texts === null) {
            return ['state' => self::UNKNOWN, 'detail' => null, 'manual' => $manual];
        }

        $found = array_values(array_filter($texts, fn (string $text): bool => str_starts_with($this->text->lower(trim($text), 'en'), $prefix)));

        if ($found === []) {
            return ['state' => self::MISSING, 'detail' => null, 'manual' => $manual];
        }

        $policy = $withPolicy && preg_match('/\bp=([a-z]+)/i', $found[0], $match) === 1 ? $this->text->lower($match[1], 'en') : null;

        return ['state' => self::PASS, 'detail' => $policy, 'manual' => $manual];
    }

    /**
     * The named selector, or the ones common mail services publish under; the first that holds a record settles it.
     *
     * @return array{state: string, detail: string|null}
     */
    private function dkim(string $domain): array
    {
        $named = trim((string) ($this->settings->mail_dkim_selector ?? config('ops_alert.dkim_selector')));
        $selectors = $named !== '' ? [$named] : config()->array('mail_health.dkim_selectors');
        $unanswered = 0;

        foreach ($selectors as $selector) {
            $selector = (string) $selector;
            $texts = $this->texts($selector.'._domainkey.'.$domain);

            if ($texts === null) {
                $unanswered++;

                continue;
            }

            foreach ($texts as $text) {
                if (str_contains($this->text->lower($text, 'en'), 'v=dkim1')) {
                    return ['state' => self::PASS, 'detail' => $selector];
                }
            }
        }

        return ['state' => $unanswered === count($selectors) ? self::UNKNOWN : self::MISSING, 'detail' => null];
    }

    /**
     * @return list<string>|null null when the name system could not be asked
     */
    private function texts(string $host): ?array
    {
        $key = 'mail_health.txt.'.$host;
        /** @var array{texts: list<string>|null}|null $hit */
        $hit = Cache::get($key);

        if ($hit === null) {
            $hit = ['texts' => $this->dns->read($host)];
            Cache::put($key, $hit, $hit['texts'] === null ? config()->integer('mail_health.failure_cache_seconds') : config()->integer('mail_health.cache_seconds'));
        }

        return $hit['texts'];
    }

    /**
     * @return array<string, mixed>
     */
    private function rates(): array
    {
        $days = max(1, $this->settings->mail_health_window_days);
        $since = now()->subDays($days);
        $sent = (int) DB::table('message_logs')->where('channel', 'email')->where('queued_at', '>=', $since)->whereIn('status', MessageLogStatus::leftValues())->count();
        $bounced = (int) DB::table('message_logs')->where('channel', 'email')->where('queued_at', '>=', $since)->where('status', MessageLogStatus::Bounced->value)->count();
        $complained = (int) DB::table('suppression_list')->where('channel', 'email')->where('reason', 'complaint')->where('created_at', '>=', $since)->count();
        $bounce = $sent === 0 ? 0.0 : $bounced * 1000 / $sent;
        $complaint = $sent === 0 ? 0.0 : $complained * 1000 / $sent;

        return [
            'days' => $days, 'sent' => $sent, 'bounced' => $bounced, 'complained' => $complained,
            'bounce_permille' => round($bounce, 1), 'complaint_permille' => round($complaint, 1),
            'bounce_threshold' => $this->settings->mail_bounce_alert_permille, 'complaint_threshold' => $this->settings->mail_complaint_alert_permille,
            'bounce_over' => $sent > 0 && $bounce > $this->settings->mail_bounce_alert_permille,
            'complaint_over' => $sent > 0 && $complaint > $this->settings->mail_complaint_alert_permille,
        ];
    }

    /**
     * @return array<string, bool> commercial template => whether its mail carries the List-Unsubscribe header
     */
    private function unsubscribeHeaders(): array
    {
        $result = [];

        foreach ($this->templates->all() as $key => $template) {
            if ($template['kind'] !== 'commercial') {
                continue;
            }

            try {
                $mailable = $this->templates->make($key, config()->string('app.locale'));
                $result[$key] = method_exists($mailable, 'headers') && array_key_exists('List-Unsubscribe', $mailable->headers()->text);
            } catch (Throwable) {
                $result[$key] = false;
            }
        }

        return $result;
    }
}

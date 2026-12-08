<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Services\Backup\Health\BackupHealthChecker;
use App\Services\Legal\PlaceholderApproval;
use App\Services\Seo\CrawlEnvironment;
use App\Settings\IntegrationSettings;
use DateTimeImmutable;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\DB;

/**
 * The part of the release gate (docs/09-testing/acceptance-criteria.md "Sürüm Kapısı", AC-OPS-02/04/06/10/13, AC-LEG-03) that the
 * application can read about itself, so `ops:launch-check` stops a deploy on it (ADR 0135). What needs a person or an outside tool stays
 * on the checklist: Lighthouse medians, the real-device rounds, the restore rehearsal's measured RPO/RTO and the lawyer's approval.
 */
final readonly class ReleaseGateChecks
{
    public function __construct(private Application $app, private BackupHealthChecker $backups, private SchedulerHeartbeat $heartbeat, private AlertRecipients $recipients, private MfaEnforcementCheck $mfa, private IntegrationSettings $integrations, private ProviderReadinessCheck $providers, private DataTransferCheck $transfers) {}

    /**
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        foreach (['config' => $this->app->configurationIsCached(), 'routes' => $this->app->routesAreCached(), 'events' => $this->app->eventsAreCached()] as $name => $cached) {
            if (! $cached) {
                $problems[] = "The {$name} cache is not built (AC-OPS-13): run the deploy optimize step.";
            }
        }

        $report = $this->backups->check();

        foreach ([...$report->issueLines(), ...$report->warnings] as $line) {
            $problems[] = 'Backup: '.$line;
        }

        if ($this->heartbeat->isStale()) {
            $problems[] = 'The scheduler heartbeat is missing or stale (AC-OPS-06): cron is not running `schedule:run`.';
        }

        if ($this->recipients->emails() === []) {
            $problems[] = 'No admin user and no OPS_ALERT_EMAIL: operational alerts have nobody to reach (AC-OPS-10).';
        }

        if (! $this->appKeyBackupConfirmed()) {
            $problems[] = 'The APP_KEY backup is not confirmed: store the live key in the password manager, then set APP_KEY_BACKUP_CONFIRMED_ON to that day (YYYY-MM-DD, SRL-04).';
        }

        if (! config()->boolean('security.csp_enforce')) {
            $problems[] = 'The Content-Security-Policy only reports (security.csp_enforce, GVN-04, Q-21, ADR 0090): remove CSP_ENFORCE=false from the live environment.';
        }

        if (! CrawlEnvironment::isCrawlable()) {
            $problems[] = 'Every page of this copy answers noindex and robots.txt blocks all crawlers (SR-15, ENV-06): the live shop must run in production without SEO_BLOCK_ALL_CRAWLERS.';
        }

        if (in_array($this->integrations->e_invoice_driver, [null, '', 'fake'], true)) {
            $problems[] = 'No real e-invoice driver is selected (integrations.e_invoice_driver, Q-94).';
        }

        foreach (DB::table('legal_document_versions')->join('legal_documents', 'legal_documents.id', '=', 'legal_document_versions.legal_document_id')->where('legal_document_versions.status', 'published')->where('legal_document_versions.approver_name', 'like', PlaceholderApproval::PREFIX.'%')->get(['legal_documents.code_key', 'legal_document_versions.locale']) as $version) {
            $problems[] = "Legal document {$version->code_key} is published in {$version->locale} without a lawyer's approval (AC-LEG, Q-14).";
        }

        foreach (DB::table('legal_document_versions')->join('legal_documents', 'legal_documents.id', '=', 'legal_document_versions.legal_document_id')->where('legal_document_versions.status', 'published')->where('legal_document_versions.approver_name', 'not like', PlaceholderApproval::PREFIX.'%')->whereNull('legal_document_versions.approval_proof_path')->get(['legal_documents.code_key', 'legal_document_versions.locale']) as $version) {
            $problems[] = "Legal document {$version->code_key} is published in {$version->locale} without an approval proof file (AC-LEG, Q-14).";
        }

        return [...$problems, ...$this->mfa->problems(), ...$this->providers->problems(), ...$this->transfers->problems()];
    }

    /**
     * A real calendar day that is not in the future; a mistyped or made-ahead date does not close the gap.
     */
    private function appKeyBackupConfirmed(): bool
    {
        $day = config()->string('ops.app_key_backup_confirmed_on');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $day);

        return $parsed !== false && $parsed->format('Y-m-d') === $day && $parsed->getTimestamp() <= now()->getTimestamp();
    }
}

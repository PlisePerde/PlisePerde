<?php

declare(strict_types=1);

use App\Jobs\BuildSeoReport;
use App\Jobs\RefreshInstagramFeed;
use App\Jobs\WarmSeoDocuments;
use App\Services\Privacy\PurgeSchedule;
use App\Services\Purchasing\SuggestionNotifier;
use App\Services\Reconciliation\Checks\CodCollectionCheck;
use App\Services\Reconciliation\Checks\CodRefusalCheck;
use App\Services\Reconciliation\Checks\ExpiredBankTransferCheck;
use App\Services\Reconciliation\Checks\FxUsageCheck;
use App\Services\Reconciliation\Checks\HolidayCalendarCheck;
use App\Services\Reconciliation\Checks\InvoiceDeadlineCheck;
use App\Services\Reconciliation\Checks\InvoiceStatusCheck;
use App\Services\Reconciliation\Checks\MaterialShortagesCheck;
use App\Services\Reconciliation\Checks\OpenReservationsCheck;
use App\Services\Reconciliation\Checks\OutboxAgeCheck;
use App\Services\Reconciliation\Checks\PurchaseReceiptsCheck;
use App\Services\Reconciliation\Checks\ShipmentQuantitiesCheck;
use App\Services\Reconciliation\Checks\WebhookAgeCheck;
use App\Services\Shipping\TrackingSchedule;
use Illuminate\Support\Facades\Schedule;

// Jobs bound to the shop's working day run on the shop's clock (regional.timezone); the nightly technical jobs and the backups stay on UTC.
$shopTimezone = config()->string('regional.timezone');

Schedule::command('queue:work', [
    '--queue' => config('ops.queue_worker.queues'),
    '--stop-when-empty',
    '--max-time' => config('ops.queue_worker.max_time_seconds'),
    '--tries' => config('ops.queue_worker.tries'),
    '--timeout' => config('ops.queue_worker.timeout_seconds'),
    '--memory' => config('ops.queue_worker.memory_mb'),
])->everyMinute()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'))->runInBackground();

// A second, short worker for the messages people wait for (sign-in codes, reset links, payments): the long worker above may sit on a slow `low` job for minutes.
Schedule::command('queue:work', [
    '--queue' => config('ops.queue_worker.priority_queues'),
    '--stop-when-empty',
    '--max-time' => config('ops.queue_worker.max_time_seconds'),
    '--tries' => config('ops.queue_worker.tries'),
    '--timeout' => config('ops.queue_worker.timeout_seconds'),
    '--memory' => config('ops.queue_worker.memory_mb'),
])->everyMinute()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'))->runInBackground();

Schedule::command('ops:heartbeat')->everyMinute()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));

Schedule::command('reservations:release-expired')->everyMinute()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('inventory:reconcile')->dailyAt(config()->string('ops.schedule.inventory_reconcile_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('payments:reconcile-unknown')->everyFiveMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'))->runInBackground();
Schedule::command('payments:retry-webhooks')->everyMinute()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('payments:reconcile-daily')->dailyAt(config()->string('ops.schedule.payment_reconciliation_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.long'));
Schedule::command('orders:reconcile')->dailyAt(config()->string('ops.schedule.orders_reconcile_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('ops:reconcile', [FxUsageCheck::KEY, InvoiceStatusCheck::KEY, InvoiceDeadlineCheck::KEY])->dailyAt(config()->string('ops.schedule.reconcile_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('ops:reconcile', [ExpiredBankTransferCheck::KEY])->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('ops:health-digest')->weeklyOn(1, config()->string('ops.schedule.health_digest_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('ops:log-scan')->weeklyOn(1, config()->string('ops.schedule.log_scan_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('ops:reconcile', [PurchaseReceiptsCheck::KEY, ShipmentQuantitiesCheck::KEY, MaterialShortagesCheck::KEY, CodRefusalCheck::KEY, CodCollectionCheck::KEY, OutboxAgeCheck::KEY, WebhookAgeCheck::KEY, HolidayCalendarCheck::KEY])->dailyAt(config()->string('ops.schedule.inventory_reconcile_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('ops:reconcile', [OpenReservationsCheck::KEY])->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
// Related-link suggestions follow the content (ADR-0789); only pages whose text or pool of targets changed are recomputed, before the warm-up renders them.
Schedule::command('related-links:refresh')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.long'))->when(config()->boolean('internal_links.enabled'));
// Content, price and stock changes and releases empty the page cache. Asking every sitemap page again minutes later keeps visitors off a cold render; without a change it runs once an hour.
Schedule::command('pages:warm', ['--when-due', '--concurrency' => config('page_cache.warm_concurrency')])->everyFiveMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.long'))->runInBackground();
Schedule::command('carts:expire')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('shipping:poll-tracking')->everyMinute()->when(static fn (): bool => app(TrackingSchedule::class)->isDue())->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('outbox:relay')->everyMinute()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('inventory:alerts')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('seo:indexnow')->cron('*/'.max(1, intdiv(config()->integer('seo.indexnow.batch_seconds'), 60)).' * * * *')->withoutOverlapping(config()->integer('ops.overlap_minutes.short'))->runInBackground();
// Sitemaps and llms files of the current content version are built in the queue before a crawler asks (AI-16, SR-07, SR-21).
Schedule::job(new WarmSeoDocuments)->everyTenMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
// The SEO report page reads this audit instead of running it while the page opens (SEO-02-0130).
Schedule::job(new BuildSeoReport)->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('automations:review-invites')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
// A printed catalogue follows its fabrics; drawn here, no visitor waits for it (spec 112).
Schedule::command('catalog:pdf')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('merchant:feed')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('automations:abandoned-carts')->everyTenMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('automations:back-in-stock')->everyTenMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('purchasing:suggest')->everyMinute()->when(static fn (): bool => app(SuggestionNotifier::class)->isDue())->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('media:alt-report')->weeklyOn(1, config()->string('ops.schedule.media_alt_report_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('content:publish-scheduled')->everyMinute()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('prices:apply-scheduled')->everyFiveMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('returns:remind-shipments')->dailyAt(config()->string('ops.schedule.return_reminder_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('privacy:purge-refund-accounts')->monthlyOn(1, config()->string('ops.schedule.consent_purge_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
// The monthly destruction run; its time comes from retention.purge_schedule (RET-03), asked every minute (PurgeSchedule).
Schedule::command('privacy:purge')->everyMinute()->when(static fn (): bool => app(PurgeSchedule::class)->isDue())->withoutOverlapping(config()->integer('ops.overlap_minutes.long'));
Schedule::command('returns:refund-deadlines')->dailyAt(config()->string('ops.schedule.privacy_deadlines_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('legal:publish-scheduled')->everyFiveMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('legal:verify-texts')->dailyAt(config()->string('ops.schedule.privacy_deadlines_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('privacy:apply-pending-erasures')->dailyAt(config()->string('ops.schedule.privacy_deadlines_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('privacy:purge-exports')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('privacy:purge-installation-photos')->everyMinute()->when(static fn (): bool => app(PurgeSchedule::class)->isDue())->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('privacy:purge-buyer-keys')->dailyAt(config()->string('ops.schedule.technical_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('privacy:purge-consents')->everyMinute()->when(static fn (): bool => app(PurgeSchedule::class)->isDue())->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('privacy:purge-supplier-contacts')->monthlyOn(1, config()->string('ops.schedule.consent_purge_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('privacy:purge-dealer-applications')->everyMinute()->when(static fn (): bool => app(PurgeSchedule::class)->isDue())->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('privacy:purge-order-contacts')->monthlyOn(1, config()->string('ops.schedule.consent_purge_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));

Schedule::command('appointments:remind')->everyFifteenMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::job(new RefreshInstagramFeed)->everyFiveMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('fx:update')->everyMinute()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('sms:check-balance')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('outbox:prune')->dailyAt(config()->string('ops.schedule.technical_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('activitylog:clean --force')->dailyAt(config()->string('ops.schedule.technical_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('messages:prune-recipients')->dailyAt(config()->string('ops.schedule.technical_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('otp:prune')->dailyAt(config()->string('ops.schedule.technical_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('webhooks:prune')->dailyAt(config()->string('ops.schedule.technical_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('cod-refusals:prune')->dailyAt(config()->string('ops.schedule.technical_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('queue:prune-failed', ['--hours' => config()->integer('ops.prune.failed_jobs_hours')])->weeklyOn(1, config()->string('ops.schedule.technical_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('queue:prune-batches', ['--hours' => config()->integer('ops.prune.batches_hours')])->dailyAt(config()->string('ops.schedule.technical_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));

Schedule::command('search:prune-queries')->dailyAt(config()->string('ops.schedule.search_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('questions:prune-votes')->dailyAt(config()->string('ops.schedule.question_votes_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('seo:prune-not-found')->dailyAt(config()->string('ops.schedule.not_found_prune_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('automations:bank-transfer-reminders')->everyTenMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('ops:backup', ['--trigger=schedule'])->dailyAt(config()->string('ops_backup.schedule.daily_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.long'))->runInBackground();
Schedule::command('backup:drive')->dailyAt(config()->string('ops_backup.schedule.drive_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.long'))->runInBackground();
Schedule::command('backup:clean')->dailyAt(config()->string('ops_backup.schedule.clean_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('backup:monitor')->dailyAt(config()->string('ops_backup.schedule.monitor_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('ops:health')->everyFiveMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('orders:complete-delivered')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('iys:sync')->everyMinute()->when(static fn (): bool => intdiv(now()->getTimestamp(), 60) % max(1, config()->integer('iys.pull_interval_minutes')) === 0)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('privacy:deadlines')->dailyAt(config()->string('ops.schedule.privacy_deadlines_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('promotions:refresh-windows')->everyMinute()->withoutOverlapping(config()->integer('ops.overlap_minutes.short'));
Schedule::command('segments:compute')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('whatsapp:sync-templates')->hourly()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('invoices:sync')->everyFifteenMinutes()->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('invoices:sync --keep-alive')->dailyAt(config()->string('ops.schedule.invoice_keep_alive_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'))->runInBackground();
Schedule::command('reports:monthly')->monthlyOn(1, config()->string('ops.schedule.monthly_report_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.long'))->runInBackground();
// The tamper evident offsite copy of the audit log; it does nothing until an offsite place and the archive password are set.
Schedule::command('audit:archive')->dailyAt(config()->string('ops.schedule.audit_archive_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.long'))->runInBackground();
Schedule::command('audit:verify')->dailyAt(config()->string('ops.schedule.audit_verify_at'))->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));
Schedule::command('ops:periodic-due --log')->dailyAt(config()->string('ops.schedule.periodic_due_at'))->timezone($shopTimezone)->withoutOverlapping(config()->integer('ops.overlap_minutes.standard'));

<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Reports\AccountingExport;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Builds a long-range accounting export in the background (T-3.8.04). The file is private, lives in the requesting staff
 * member's own folder and is removed after `exports.ttl_hours`; the requester gets a panel notification when it is ready.
 */
final class GenerateAccountingExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public readonly int $userId, public readonly string $dataset, public readonly string $from, public readonly string $to, public readonly string $format = AccountingExport::CSV)
    {
        $this->onQueue(QueueName::Low->value);
        $this->timeout = config()->integer('exports.job_timeout_seconds');
    }

    /**
     * The requester is told when the file could not be built, instead of waiting for a notification that never comes.
     */
    public function failed(Throwable $exception): void
    {
        $user = User::query()->find($this->userId);

        if ($user instanceof User) {
            Notification::make()->title(__('admin_export.failed', ['file' => AccountingExport::fileName($this->dataset, $this->from, $this->to, $this->format)]))->danger()->sendToDatabase($user);
        }
    }

    /**
     * Growing waits before another attempt (queues-scheduler, "Geri cekilme").
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(AccountingExport $export, AuditLogger $audit): void
    {
        $user = User::query()->find($this->userId);

        if (! $user instanceof User || ! $user->can('export_data') || ! in_array($this->dataset, AccountingExport::DATASETS, true) || ! in_array($this->format, AccountingExport::FORMATS, true)) {
            return;
        }

        if (in_array($this->dataset, AccountingExport::PERSONAL_DATASETS, true) && ! $user->can('view_personal_data')) {
            return;
        }

        $disk = Storage::disk(config()->string('exports.disk'));
        $name = AccountingExport::fileName($this->dataset, $this->from, $this->to, $this->format);
        $path = config()->string('exports.directory').'/'.$user->public_id.'/'.$name;
        $disk->makeDirectory(dirname($path));
        $export->writeTo($disk->path($path), $this->format, $this->dataset, CarbonImmutable::parse($this->from), CarbonImmutable::parse($this->to), $user->can('view_personal_data'));

        $audit->record('export', 'accounting_export_ready', 'Accounting export generated', ['dataset' => $this->dataset, 'from' => $this->from, 'to' => $this->to], null, $user);
        Notification::make()->title(__('admin_export.ready', ['file' => $name]))->success()->sendToDatabase($user);
    }
}

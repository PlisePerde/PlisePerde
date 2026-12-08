<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Mail\PersonalDataReadyMail;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Documents\PdfFactory;
use App\Services\Privacy\ExportLifetime;
use App\Services\Privacy\PersonalDataExport;
use App\Services\Privacy\PersonalDataPdfRows;
use App\Services\Privacy\PrivacyRequests;
use App\Settings\GeneralSettings;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Builds the member's data export as JSON and as a readable PDF in the background and tells them it is ready (MUS-83). The
 * files are private and removed after `legal.export_link_ttl_hours`.
 */
final class ExportPersonalData implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    /** While one export of a member waits or runs, another request adds none, so the file limit also counts the waiting one. */
    public int $uniqueFor = 3600;

    /** One attempt: a retry after the files were written would leave a second pair of files and a second audit entry. */
    public int $tries = 1;

    /** @param  int|null  $requestId  the staff-handled request this export answers; null when the member asked for it */
    public function __construct(public readonly int $userId, public readonly ?int $requestId = null)
    {
        $this->onQueue(QueueName::Low->value);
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

    public function uniqueId(): string
    {
        return $this->userId.':'.($this->requestId ?? 0);
    }

    public function handle(PersonalDataExport $export, GeneralSettings $general, AuditLogger $audit): void
    {
        $user = User::query()->find($this->userId);

        if (! $user instanceof User || $user->status === User::STATUS_ANONYMIZED) {
            return;
        }

        $data = $export->data($user);
        $locale = $user->preferred_locale ?? app()->getLocale();
        $stamp = now()->format('YmdHis').'-'.Str::lower(Str::random(6));
        $directory = config()->string('privacy.export_directory').'/'.$user->public_id;
        $disk = Storage::disk(config()->string('privacy.export_disk'));
        $files = [$directory.'/'.$stamp.'.json', $directory.'/'.$stamp.'.pdf'];

        try {
            // Everything that leaves personal data on disk sits inside the try: a failing PDF render or mail removes the JSON too (ADR 0028).
            $disk->put($files[0], json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            $disk->put($files[1], app(PdfFactory::class)->render(view('pdf.personal-data', ['brand' => $general->brand_name, 'locale' => $locale] + app(PersonalDataPdfRows::class)->document($data, $locale))->render()));
            Mail::to($user->email)->send(new PersonalDataReadyMail($locale, app(ExportLifetime::class)->hours()));
        } catch (Throwable $exception) {
            // The member was never told the files exist: remove them and leave the job failed, so no orphan personal data stays on disk.
            $disk->delete($files);

            throw $exception;
        }

        $audit->record('privacy', 'data_export_ready', 'Personal data export generated', ['reference' => $user->public_id], $user, $user);

        if ($this->requestId === null) {
            app(PrivacyRequests::class)->recordMember($user, 'export', true);

            return;
        }

        DB::table('privacy_requests')->where('id', $this->requestId)->where('status', 'in_progress')->update(['export_prepared_at' => now(), 'updated_at' => now()]);
    }
}

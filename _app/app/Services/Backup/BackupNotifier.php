<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Enums\BackupType;
use App\Logging\MaskSensitiveLogData;
use App\Mail\BackupAlertMail;
use App\Services\Operations\AlertRecipients;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends the failure and health alerts to the admins (Q-88) and, when set, to `settings: backup.notification_email`
 * (BCK-05). It uses the mailer named by `ops_backup.mailer` (a `.env` SMTP that does not need the database, Q-40) and
 * never lets a mail problem hide the backup error.
 */
final readonly class BackupNotifier
{
    public function __construct(private BackupConfig $config, private AlertRecipients $recipients) {}

    public function failed(BackupType $type, string $message): void
    {
        $this->send('failed', ['type' => $type->value, 'detail' => $this->clean($message)]);
    }

    /**
     * The every-third-day upload to Google Drive failed; the local backup is not affected.
     */
    public function driveFailed(string $message): void
    {
        $this->send('drive_failed', ['type' => '', 'detail' => $this->clean($message)]);
    }

    /**
     * @param  list<string>  $issues
     */
    public function unhealthy(array $issues): void
    {
        $this->send('unhealthy', ['type' => '', 'detail' => implode("\n", array_map($this->clean(...), $issues))]);
    }

    /**
     * @param  array{type: string, detail: string}  $data
     */
    private function send(string $kind, array $data): void
    {
        Log::error('Backup alert: '.$kind, $data);
        $recipients = $this->recipients->emails([rescue($this->config->notificationEmail(...), null, false)]);

        if ($recipients === []) {
            return;
        }

        try {
            $mailer = config('ops_backup.mailer');
            Mail::mailer(is_string($mailer) && $mailer !== '' ? $mailer : null)->to($recipients)->send(new BackupAlertMail($kind, $data['type'], $data['detail']));
        } catch (Throwable $exception) {
            Log::error('Backup alert mail failed: '.class_basename($exception));
        }
    }

    private function clean(string $message): string
    {
        // The alert goes out by e-mail: addresses, tokens and long opaque strings that a tool message may quote are masked like in the log.
        return Str::limit((new MaskSensitiveLogData)->redactText($message), (int) config('ops_backup.message_limit'));
    }
}

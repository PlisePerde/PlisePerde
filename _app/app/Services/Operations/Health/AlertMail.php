<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

use App\Services\Operations\AlertRecipients;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one plain alert mail through the `.env` mailer: no database setting, no brand layout, no queue (MON-10).
 */
final readonly class AlertMail
{
    public function __construct(private AlertRecipients $recipients) {}

    /**
     * @param  string  $tags  e.g. "[P1]" or "[RESOLVED]"; the environment is appended
     * @return bool whether the mail left; a failure is written to the log and never thrown
     */
    public function send(string $tags, string $summary, string $body): bool
    {
        $environment = app()->environment();
        $release = config('ops_alert.release');
        $subject = $tags.'['.$environment.'] '.$summary;
        $body .= "\n\nEnvironment: ".$environment.(is_string($release) && $release !== '' ? "\nRelease: ".$release : '');
        $recipients = $this->recipients->emails();

        if ($recipients === []) {
            Log::critical('Operations alert without an admin and without OPS_ALERT_EMAIL: '.$subject.' | '.str_replace("\n", ' | ', $body));

            return false;
        }

        try {
            $mailer = config('ops_alert.mailer');
            Mail::mailer(is_string($mailer) && $mailer !== '' ? $mailer : null)->raw($body, static function ($message) use ($recipients, $subject): void {
                $message->to($recipients)->subject($subject);
            });
        } catch (Throwable $exception) {
            Log::critical('Operations alert mail failed: '.class_basename($exception).' | '.$subject);

            return false;
        }

        return true;
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Filament\Support\ExportPasswordField;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Newsletter\SubscriberExport;
use App\Services\Reports\CsvFile;
use App\Services\Reports\SpreadsheetText;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download of the sendable or the suppressed list for an external e-mail tool (X-05). It carries whole addresses, so it needs
 * `export_data` and `view_personal_data` besides the right to see the list, and every download is written to the audit log
 * with the number of rows and never an address. The file is comma separated without a byte order mark, which e-mail tools
 * import as it is.
 */
final class ExportSubscribersAction
{
    public static function make(): Action
    {
        return Action::make('exportSubscribers')
            ->label(__('content_followups.subscribers.export'))
            ->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
            ->authorize(static fn (): bool => self::may())
            ->modalDescription(__('content_followups.subscribers.export_help'))
            ->schema([
                Radio::make('list')->label(__('content_followups.subscribers.list'))->required()->default(SubscriberExport::SENDABLE)
                    ->options([SubscriberExport::SENDABLE => __('content_followups.subscribers.sendable'), SubscriberExport::SUPPRESSED => __('content_followups.subscribers.suppressed')])
                    ->descriptions([SubscriberExport::SENDABLE => __('content_followups.subscribers.sendable_help'), SubscriberExport::SUPPRESSED => __('content_followups.subscribers.suppressed_help')]),
                ExportPasswordField::make(),
                Checkbox::make('acknowledged')->label(__('content_followups.subscribers.acknowledge'))->accepted(),
            ])
            ->modalSubmitActionLabel(__('content_followups.subscribers.download'))
            ->action(static function (array $data): ?StreamedResponse {
                abort_unless(self::may(), 403);
                $list = $data['list'] === SubscriberExport::SUPPRESSED ? SubscriberExport::SUPPRESSED : SubscriberExport::SENDABLE;

                return self::download($list);
            });
    }

    public static function may(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('viewAny', NewsletterSubscriber::class) && $user->can('export_data') && $user->can('view_personal_data');
    }

    private static function download(string $list): ?StreamedResponse
    {
        // Written to a temporary stream first, so the audit record holds the real number of rows.
        $stream = fopen('php://temp', 'w+b');

        if ($stream === false) {
            throw new RuntimeException('The temporary export stream could not be opened.');
        }

        CsvFile::begin($stream);
        fputcsv($stream, SubscriberExport::HEADERS[$list], CsvFile::DELIMITER, '"', '');
        $count = 0;

        foreach (app(SubscriberExport::class)->rows($list) as $row) {
            fputcsv($stream, SpreadsheetText::row($row), CsvFile::DELIMITER, '"', '');
            $count++;
        }

        if ($count === 0) {
            // A file with only its header row looks like a failed download; say that the list is empty and keep no export record.
            fclose($stream);
            Notification::make()->warning()->title(__('content_followups.subscribers.nothing_to_export'))->send();

            return null;
        }

        app(AuditLogger::class)->record('export', 'newsletter_subscribers_exported', 'Newsletter list exported', ['list' => $list, 'rows' => $count], null, Auth::user());
        rewind($stream);

        return response()->streamDownload(static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 'newsletter-'.$list.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

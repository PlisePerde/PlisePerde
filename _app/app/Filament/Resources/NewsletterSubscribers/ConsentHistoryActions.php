<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use App\Filament\Support\MaskedAddress;
use App\Models\LegalDocument;
use App\Models\NewsletterSubscriber;
use App\Services\Audit\AuditLogger;
use App\Services\Messaging\ConsentHistory;
use App\Services\Reports\CsvFile;
use App\Services\Reports\SpreadsheetText;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The permission history of a subscriber and its downloadable proof (blueprint admin-findings-fix 011). Both are audited.
 */
final class ConsentHistoryActions
{
    private const array EXPORT_COLUMNS = ['occurred_at', 'channel', 'purpose', 'action', 'source', 'document', 'version', 'iys_status', 'iys_reference', 'evidence_sha256'];

    public static function history(): Action
    {
        return Action::make('history')
            ->label(__('admin_consent_history.history'))
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->authorize(static fn (NewsletterSubscriber $record): bool => (bool) Auth::user()?->can('view', $record))
            ->modalWidth(Width::SevenExtraLarge)
            ->modalHeading(static fn (NewsletterSubscriber $record): string => (string) MaskedAddress::of($record->recipient_key))
            ->mountUsing(static fn (NewsletterSubscriber $record) => self::audit('consent_history_viewed', 'Consent history viewed', $record))
            ->schema([
                RepeatableEntry::make('history')->hiddenLabel()
                    ->state(static fn (NewsletterSubscriber $record): array => app(ConsentHistory::class)->of($record->recipient_key))
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        TextEntry::make('occurred_at')->label(__('admin_consent_history.occurred_at'))->dateTime(),
                        TextEntry::make('action')->label(__('admin_common.status'))->badge()
                            ->color(static fn (string $state): string => $state === 'granted' ? 'success' : 'gray')
                            ->formatStateUsing(static fn (string $state): string => (string) __('admin_lists.consent_actions.'.$state)),
                        TextEntry::make('channel')->label(__('admin_consent_history.channel'))->badge()
                            ->formatStateUsing(static fn (string $state): string => trans()->has('admin_automation.ch.'.$state) ? (string) __('admin_automation.ch.'.$state) : $state),
                        TextEntry::make('purpose')->label(__('admin_consent_history.purpose')),
                        TextEntry::make('source')->label(__('admin_lists.source')),
                        TextEntry::make('version')->label(__('admin_consent_history.text_version'))->placeholder('—')
                            ->url(static fn (Get $get): ?string => self::documentUrl($get('document'))),
                        TextEntry::make('document')->label(__('admin_consent_history.document'))->placeholder('—')
                            ->formatStateUsing(static fn (string $state): string => (string) __('store.legal.documents.'.$state)),
                        TextEntry::make('iys_status')->label(__('admin_lists.iys_status'))->formatStateUsing(static fn (string $state): string => (string) __('admin_lists.iys_statuses.'.$state)),
                        TextEntry::make('iys_reference')->label(__('admin_consent_history.iys_reference'))->placeholder('—'),
                    ]),
            ])
            ->modalSubmitAction(false);
    }

    public static function exportEvidence(): Action
    {
        return Action::make('exportEvidence')
            ->label(__('admin_consent_history.export'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->authorize(static fn (NewsletterSubscriber $record): bool => (bool) Auth::user()?->can('view', $record) && (bool) Auth::user()->can('view_personal_data'))
            ->action(static function (NewsletterSubscriber $record): StreamedResponse {
                abort_unless((bool) Auth::user()?->can('view_personal_data'), 403);
                $rows = app(ConsentHistory::class)->of($record->recipient_key);
                $address = $record->recipient_key;
                self::audit('consent_evidence_exported', 'Consent evidence exported', $record);

                return response()->streamDownload(static function () use ($rows, $address): void {
                    $out = fopen('php://output', 'wb');

                    if ($out === false) {
                        return;
                    }

                    CsvFile::begin($out);
                    fputcsv($out, ['recipient', ...self::EXPORT_COLUMNS], CsvFile::DELIMITER, '"', '');

                    foreach ($rows as $row) {
                        fputcsv($out, SpreadsheetText::row([$address, ...array_map(static fn (string $column): string => (string) $row[$column], self::EXPORT_COLUMNS)]), CsvFile::DELIMITER, '"', '');
                    }

                    fclose($out);
                }, 'consent-evidence-'.$record->getKey().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            });
    }

    private static function documentUrl(mixed $code): ?string
    {
        $document = is_string($code) ? LegalDocument::query()->where('code_key', $code)->first() : null;

        return $document instanceof LegalDocument && LegalDocumentResource::canView($document) ? LegalDocumentResource::getUrl('view', ['record' => $document]) : null;
    }

    private static function audit(string $event, string $description, NewsletterSubscriber $record): void
    {
        // The consent row id names the record; the address itself stays out of the log.
        app(AuditLogger::class)->record('privacy', $event, $description, ['consent' => $record->getKey()], null, Auth::user());
    }
}

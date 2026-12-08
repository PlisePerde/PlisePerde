<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Exceptions\Pricing\BulkPriceException;
use App\Jobs\ParseBulkPriceSheet;
use App\Services\Audit\AuditLogger;
use App\Services\Pricing\BulkPriceChange;
use App\Services\Pricing\BulkPricePreview;
use App\Services\Pricing\BulkPriceSheet;
use App\Services\Pricing\BulkPriceTargets;
use App\Services\Spreadsheets\ParseResults;
use App\Services\Uploads\TemporaryUploadPath;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Price file exchange of the bulk price page: the export of the selection and the queued reading of an uploaded file.
 */
trait TransfersBulkPriceSheet
{
    abstract public static function canAccess(): bool;

    /** Disk of the uploaded price file; it is deleted as soon as it is read. */
    private const string UPLOAD_DISK = 'local';

    private const string UPLOAD_DIRECTORY = 'bulk-price/tmp';

    /** @var list<array{type: string, id: int, new: int}> exact new prices read from an uploaded file; while set they replace the form's change */
    #[Locked]
    public array $sheetChanges = [];

    #[Locked]
    public string $sheetName = '';

    /** The ticket of an uploaded price file still waiting in the queue. */
    #[Locked]
    public string $parseTicket = '';

    #[Locked]
    public string $pendingSheetName = '';

    /**
     * The price file of the current selection (every price it touches with its current value and an empty `new_price` column).
     */
    public function exportSheet(string $format): ?StreamedResponse
    {
        $actor = $this->authorizeAction();
        abort_unless(in_array($format, BulkPriceSheet::FORMATS, true), 422);
        [$productIds, , , $overrides, $optionGroupIds] = $this->input(withChange: false);

        if (app(BulkPriceTargets::class)->targets($productIds, $overrides, $optionGroupIds) === []) {
            Notification::make()->title(__('admin.bulk_price.export_empty'))->warning()->send();

            return null;
        }

        app(AuditLogger::class)->record('export', 'bulk_price_sheet_exported', 'Bulk price file exported', ['format' => $format, 'products' => count($productIds), 'option_groups' => count($optionGroupIds)], null, $actor);

        return response()->streamDownload(static function () use ($format, $productIds, $overrides, $optionGroupIds): void {
            app(BulkPriceSheet::class)->writeTo('php://output', $format, $productIds, $overrides, $optionGroupIds);
        }, 'bulk-prices-'.now()->format('Ymd-His').'.'.$format, ['Content-Type' => BulkPriceSheet::contentType($format)]);
    }

    /**
     * Queues an uploaded price file for reading (SEC-55); {@see collectSheet()} shows the preview when it has been read.
     *
     * @param  array<string, mixed>  $data
     */
    public function importSheet(array $data): void
    {
        $this->authorizeAction();
        $file = is_string($data['file'] ?? null) && $data['file'] !== '' ? $data['file'] : null;
        abort_if($file === null, 422);
        $file = TemporaryUploadPath::within($file, self::UPLOAD_DIRECTORY);

        $this->parseTicket = (string) Str::ulid();
        $this->pendingSheetName = is_string($data['source_name'] ?? null) ? $data['source_name'] : basename($file);
        ParseBulkPriceSheet::dispatch($this->parseTicket, self::UPLOAD_DISK, $file, $this->pendingSheetName);
        $this->collectSheet();
    }

    /**
     * Takes the queued reading's result, once: the exact new prices become the preview, applying then writes them.
     */
    public function collectSheet(): void
    {
        $this->authorizeAction();
        $result = $this->parseTicket === '' ? null : app(ParseResults::class)->pull($this->parseTicket);

        if ($result === null) {
            return;
        }

        $name = $this->pendingSheetName;
        $this->parseTicket = '';
        $this->pendingSheetName = '';

        if (isset($result['problems'])) {
            /** @var list<array{line: int|null, code: string}> $problems */
            $problems = $result['problems'];
            Notification::make()->title($this->problemText($problems))->danger()->send();

            return;
        }

        /** @var list<array{type: string, id: int, new: int}> $changes */
        $changes = $result['changes'];

        try {
            $rows = app(BulkPriceChange::class)->previewSheet($changes);
        } catch (BulkPriceException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();

            return;
        }

        $this->sheetChanges = $changes;
        $this->sheetName = $name;
        $this->preview = $rows;
        $this->previewFingerprint = BulkPricePreview::fingerprint([$changes], $rows);
        Notification::make()->title(__('admin.bulk_price.import_ready', ['count' => count($changes), 'name' => $name]))->success()->send();
    }

    public function forgetSheet(): void
    {
        $this->sheetChanges = [];
        $this->sheetName = '';
    }

    /**
     * @param  list<array{line: int|null, code: string}>  $problems
     */
    private function problemText(array $problems): string
    {
        $lines = array_map(static fn (array $problem): string => (string) ($problem['line'] === null
            ? __('admin.bulk_price.problems.'.$problem['code'])
            : __('admin.bulk_price.problem_line', ['line' => $problem['line'], 'problem' => __('admin.bulk_price.problems.'.$problem['code'])])), array_slice($problems, 0, 5));

        return implode(' ', $lines);
    }

    /**
     * @return array<Action>
     */
    protected function sheetHeaderActions(): array
    {
        return [
            Action::make('export')->label(__('admin.bulk_price.export'))->color('gray')->icon(Heroicon::OutlinedArrowDownTray)->visible(static fn (): bool => static::canAccess())
                ->schema([Select::make('format')->label(__('admin.bulk_price.export_format'))->required()->default(BulkPriceSheet::CSV)->selectablePlaceholder(false)->options(array_combine(BulkPriceSheet::FORMATS, array_map(static fn (string $format): string => (string) __('accounting_export.formats.'.$format), BulkPriceSheet::FORMATS)))])
                ->action(fn (array $data): ?StreamedResponse => $this->exportSheet((string) $data['format'])),
            Action::make('import')->label(__('admin.bulk_price.import_action'))->color('gray')->icon(Heroicon::OutlinedArrowUpTray)->visible(static fn (): bool => static::canAccess())
                ->schema([
                    FileUpload::make('file')->label(__('admin.bulk_price.import_file'))->helperText(__('admin.bulk_price.import_hint'))->required()->disk(self::UPLOAD_DISK)->directory(self::UPLOAD_DIRECTORY)->visibility('private')->storeFileNamesIn('source_name')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'])->maxSize(config()->integer('uploads.price_table_import_max_kilobytes')),
                ])
                ->action(fn (array $data) => $this->importSheet($data)),
            Action::make('clearSheet')->label(__('admin.bulk_price.clear_sheet'))->color('gray')->visible(fn (): bool => $this->sheetChanges !== [])->action(function (): void {
                $this->forgetSheet();
                $this->forgetPreview();
            }),
        ];
    }
}

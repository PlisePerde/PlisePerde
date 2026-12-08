<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Exceptions\Pricing\BulkPriceSheetException;
use App\Services\Pricing\BulkPriceSheet;
use App\Services\Pricing\SheetExtension;
use App\Services\Spreadsheets\ParseResults;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Reads an uploaded bulk price file in the queue (SEC-55); a CSV is stored as `.txt`, so the kind comes from the name it was uploaded under (TD-189). The result is either the exact new prices or the file's problems;
 * the upload is deleted either way. Nothing is written to the catalogue here.
 */
final class ParseBulkPriceSheet implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public readonly string $ticket, public readonly string $disk, public readonly string $path, public readonly string $sourceName = '')
    {
        $this->timeout = config()->integer('uploads.parse_timeout_seconds');
        $this->onQueue(QueueName::Low->value);
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(BulkPriceSheet $sheet, ParseResults $results): void
    {
        $disk = Storage::disk($this->disk);

        try {
            $results->put($this->ticket, ['changes' => $sheet->read($disk->path($this->path), SheetExtension::of($this->sourceName, $this->path))]);
        } catch (BulkPriceSheetException $exception) {
            $results->put($this->ticket, ['problems' => $exception->problems]);
        } finally {
            $disk->delete($this->path);
        }
    }

    public function failed(?Throwable $exception): void
    {
        Storage::disk($this->disk)->delete($this->path);
        app(ParseResults::class)->put($this->ticket, ['problems' => [['line' => null, 'code' => 'unreadable_file']]]);
    }
}

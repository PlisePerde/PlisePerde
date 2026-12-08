<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\Pricing\PriceSheetText;
use App\Enums\QueueName;
use App\Exceptions\Pricing\PriceMatrixImportException;
use App\Models\Product;
use App\Models\User;
use App\Services\Pricing\PriceImportProblems;
use App\Services\Pricing\PriceTableDraft;
use App\Services\Pricing\PriceTableFileReader;
use App\Services\Pricing\SheetExtension;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Reads an uploaded price table file in the queue and creates the draft (SEC-55). The person who uploaded it gets a panel
 * notification: ready, or the problems with their spreadsheet cells. The upload is deleted either way.
 */
final class ImportPriceTableFile implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public function __construct(
        public readonly int $userId,
        public readonly int $productId,
        public readonly string $name,
        public readonly string $family,
        public readonly string $disk,
        public readonly string $path,
        public readonly string $sourceName,
    ) {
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

    public function handle(PriceTableFileReader $reader, PriceTableDraft $drafts, PriceImportProblems $problems): void
    {
        $disk = Storage::disk($this->disk);
        $user = User::query()->find($this->userId);
        $sheet = null;

        try {
            if (! $user instanceof User || ! $user->can('edit_prices')) {
                return;
            }

            $sheet = $reader->read($disk->path($this->path), SheetExtension::of($this->sourceName, $this->path));
            $drafts->create(Product::query()->findOrFail($this->productId), $this->name, $this->family, $sheet->text, $user, $this->sourceName);
            Notification::make()->success()->title(__('price_table_import.imported', ['file' => $this->sourceName]))->sendToDatabase($user);
        } catch (PriceMatrixImportException $exception) {
            $this->reject($user, $problems->describe($exception, $sheet instanceof PriceSheetText ? $sheet : null));
        } finally {
            $disk->delete($this->path);
        }
    }

    public function failed(?Throwable $exception): void
    {
        Storage::disk($this->disk)->delete($this->path);
        $user = User::query()->find($this->userId);

        if ($user instanceof User) {
            $this->reject($user, (string) __('price_table_import.problems.failed'));
        }
    }

    private function reject(User $user, string $body): void
    {
        Notification::make()->danger()->title(__('price_table_import.rejected_file', ['file' => $this->sourceName]))->body($body)->sendToDatabase($user);
    }
}

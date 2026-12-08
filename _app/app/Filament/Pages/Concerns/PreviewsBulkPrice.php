<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Services\Pricing\BulkPriceCostFloor;
use Closure;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Livewire\Attributes\Locked;

/**
 * The preview state of the bulk price page: the rows, their page, the fingerprint they were worked out from and the table that shows them.
 */
trait PreviewsBulkPrice
{
    /** @var list<array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}> */
    #[Locked]
    public array $preview = [];

    public int $previewPage = 1;

    /** @var array<string, mixed> kept for this request only; Livewire never carries a private property over */
    private array $previewMemo = [];

    /** Set by a preview; empty once anything it was worked out from has changed. */
    #[Locked]
    public string $previewFingerprint = '';

    private function belowCost(): int
    {
        return $this->oncePerPreview('below_cost', fn (): int => app(BulkPriceCostFloor::class)->countBelow($this->preview));
    }

    /**
     * A figure of the current preview, calculated once however often the screen asks for it in one request. A new preview
     * has a new fingerprint (or another size), so nothing stale is served after the preview changes.
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $calculate
     * @return TValue
     */
    private function oncePerPreview(string $key, Closure $calculate): mixed
    {
        $key .= '|'.$this->previewFingerprint.'|'.count($this->preview);

        return $this->previewMemo[$key] ??= $calculate();
    }

    private function previewTable(string $name): RepeatableEntry
    {
        $cell = static fn (string $key): TextEntry => TextEntry::make($key)->color(static fn (Get $get): ?string => $get('valid') ? null : 'danger');

        return RepeatableEntry::make($name)->hiddenLabel()
            ->table([
                TableColumn::make(__('admin.bulk_price.target')),
                TableColumn::make(__('admin.bulk_price.old')),
                TableColumn::make(__('admin.bulk_price.new')),
                TableColumn::make(__('order_ops.bulk_price.difference')),
            ])
            ->schema([$cell('target'), $cell('old'), $cell('new'), $cell('difference')]);
    }

    private function forgetPreview(): void
    {
        $this->previewMemo = [];
        $this->previewPage = 1;
        $this->preview = [];
        $this->previewFingerprint = '';
    }
}

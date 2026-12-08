<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Documents\DocumentDownloads;
use App\Services\Documents\DocumentPreviews;
use App\Services\Documents\DocumentRenderer;
use App\Services\Production\CutSheetPrints;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Js;
use RuntimeException;

/**
 * The documents of one order: preview, summary, production sheet and picking list. Each step checks its permissions again and
 * writes what it produced to the audit log.
 */
final class OrderDocumentActions
{
    /**
     * @return list<Action>
     */
    public static function make(ViewOrder $page): array
    {
        return [
            Action::make('previewDocument')
                ->label(__('documents_admin.preview.action'))
                ->visible(static fn (): bool => Auth::user() instanceof User && Auth::user()->can('view', $page->orderModel()))
                ->schema([
                    Select::make('type')->label(__('documents_admin.preview.type'))->required()
                        ->options(static fn (): array => self::previewTypes($page)),
                    Radio::make('format')->label(__('documents_admin.preview.format'))->required()->default('pdf')
                        ->options(['pdf' => __('documents_admin.preview.formats.pdf'), 'html' => __('documents_admin.preview.formats.html')]),
                ])
                ->action(static function (array $data, ViewOrder $livewire) use ($page): void {
                    $actor = Auth::user();
                    $order = $page->orderModel();
                    abort_unless($actor instanceof User && app(DocumentPreviews::class)->may($actor, (string) $data['type'], $order), 403);

                    $livewire->js('window.open('.Js::from(route('filament.admin.documents.preview', ['publicId' => $order->public_id, 'type' => $data['type'], 'format' => $data['format']])).', "_blank", "noopener")');
                }),
            Action::make('downloadSummary')
                ->label(__('admin.orders.download_summary'))
                ->visible(static function (): bool {
                    $user = Auth::user();

                    return $user instanceof User && $user->can('view_prices') && $user->can('view_personal_data');
                })
                ->action(static function () use ($page) {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $actor->can('view_prices') && $actor->can('view_personal_data') && $actor->can('view', $page->orderModel()), 403);
                    $order = $page->orderModel();
                    app(AuditLogger::class)->record('documents', 'generated', 'Order summary generated', ['document' => 'order_summary', 'order' => $order->public_id], $order);

                    return response()->streamDownload(static function () use ($order): void {
                        echo app(DocumentRenderer::class)->orderSummaryPdf($order);
                    }, 'order-'.$order->order_number.'.pdf', ['Content-Type' => 'application/pdf']);
                }),
            Action::make('downloadProductionSheet')
                ->label(__('admin.orders.download_production_sheet'))
                ->visible(static fn (): bool => Auth::user() instanceof User && Auth::user()->can('view', $page->orderModel()))
                ->schema([
                    Toggle::make('with_prices')->label(__('admin.orders.sheet_with_prices'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices') && (Auth::user()->can('view_personal_data') || Auth::user()->can('print_priced_anonymous_sheet'))),
                    Toggle::make('with_customer')->label(__('admin.orders.sheet_with_customer'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                ])
                ->action(static function (array $data) use ($page) {
                    $actor = Auth::user();
                    $order = $page->orderModel();
                    abort_unless($actor instanceof User && $actor->can('view', $order), 403);
                    $withPrices = (bool) ($data['with_prices'] ?? false);
                    $withCustomer = (bool) ($data['with_customer'] ?? false);
                    abort_if($withPrices && ! $actor->can('view_prices'), 403);
                    abort_if($withCustomer && ! $actor->can('view_personal_data'), 403);

                    if ($withPrices && ! $withCustomer && ! $actor->can('print_priced_anonymous_sheet')) {
                        Notification::make()->title(__('documents_admin.priced_anonymous_refused'))->danger()->send();

                        return null;
                    }
                    app(AuditLogger::class)->record('documents', 'generated', 'Production sheet generated', ['document' => 'production_sheet', 'with_prices' => $withPrices, 'with_customer' => $withCustomer, 'order' => $order->public_id], $order);

                    $sheet = app(DocumentRenderer::class)->productionSheetPdf($order, $withPrices, $withCustomer);
                    app(CutSheetPrints::class)->record(app(CutSheetPrints::class)->jobIdsOf($order->id), (int) $actor->id);

                    return response()->streamDownload(static function () use ($sheet): void {
                        echo $sheet;
                    }, 'production-'.$order->order_number.'.pdf', ['Content-Type' => 'application/pdf']);
                }),
            Action::make('downloadBarcodeLabels')
                ->label(__('documents_extra.actions.order_labels'))
                ->visible(static fn (): bool => Auth::user() instanceof User && Auth::user()->can('view', $page->orderModel()))
                ->action(static function () use ($page) {
                    $actor = Auth::user();
                    $order = $page->orderModel();
                    abort_unless($actor instanceof User && $actor->can('view', $order), 403);

                    try {
                        $pdf = app(DocumentDownloads::class)->orderLabels($order, $actor);
                    } catch (RuntimeException) {
                        Notification::make()->title(__('documents_extra.actions.not_found'))->danger()->send();

                        return null;
                    }

                    return response()->streamDownload(static function () use ($pdf): void {
                        echo $pdf;
                    }, 'barcode-labels-'.$order->order_number.'.pdf', ['Content-Type' => 'application/pdf']);
                }),
            Action::make('downloadPickingList')
                ->label(__('admin.orders.download_picking_list'))
                ->visible(static fn (): bool => Auth::user() instanceof User && Auth::user()->can('view', $page->orderModel()))
                ->action(static function () use ($page) {
                    $actor = Auth::user();
                    $order = $page->orderModel();
                    abort_unless($actor instanceof User && $actor->can('view', $order), 403);
                    app(AuditLogger::class)->record('documents', 'generated', 'Picking list generated', ['document' => 'picking_list', 'order' => $order->public_id], $order);

                    return response()->streamDownload(static function () use ($order): void {
                        echo app(DocumentRenderer::class)->pickingListPdf($order);
                    }, 'picking-list-'.$order->order_number.'.pdf', ['Content-Type' => 'application/pdf']);
                }),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function previewTypes(ViewOrder $page): array
    {
        $actor = Auth::user();

        if (! $actor instanceof User) {
            return [];
        }

        $order = $page->orderModel();

        return collect(DocumentPreviews::ORDER_TYPES)->filter(static fn (string $type): bool => app(DocumentPreviews::class)->may($actor, $type, $order))
            ->mapWithKeys(static fn (string $type): array => [$type => (string) __('documents_admin.preview.types.'.$type)])->all();
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionJobs\Pages;

use App\Filament\Resources\ProductionJobs\Actions\QualityPhotoDownload;
use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Models\Order;
use App\Models\ProductionJob;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Documents\DocumentRenderer;
use App\Services\Production\CutSheetPrints;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

final class ViewProductionJob extends ViewRecord
{
    #[\Override]
    protected static string $resource = ProductionJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadSheet')
                ->label(__('admin.production.download_sheet'))
                ->visible(static fn (): bool => Auth::user() instanceof User && Auth::user()->can('view', ProductionJob::class))
                ->action(function () {
                    $actor = Auth::user();
                    $job = $this->getRecord();
                    abort_unless($actor instanceof User && $job instanceof ProductionJob && $actor->can('view', $job), 403);
                    $order = Order::query()->findOrFail($job->order_id);
                    app(AuditLogger::class)->record('documents', 'generated', 'Production sheet generated', ['document' => 'production_sheet', 'with_prices' => false, 'with_customer' => false, 'order' => $order->public_id, 'production_job' => $job->public_id], $order);

                    $sheet = app(DocumentRenderer::class)->productionSheetPdf($order, productionJobId: $job->id);
                    app(CutSheetPrints::class)->record([$job->id], (int) $actor->id);

                    return response()->streamDownload(static function () use ($sheet): void {
                        echo $sheet;
                    }, 'production-'.$order->order_number.'.pdf', ['Content-Type' => 'application/pdf']);
                }),
            QualityPhotoDownload::make(),
            ...ProductionJobResource::transitionActions(),
        ];
    }
}

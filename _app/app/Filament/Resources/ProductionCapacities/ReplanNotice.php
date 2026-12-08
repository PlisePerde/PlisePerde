<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionCapacities;

use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Services\Production\ReplanMarker;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * Says how many jobs wait for a new day after the capacity changed (admin-work-calendar.md, AR-04).
 */
final class ReplanNotice
{
    public static function send(): void
    {
        $waiting = app(ReplanMarker::class)->waiting();

        if ($waiting === 0) {
            return;
        }

        Notification::make()->warning()->persistent()->title(__('order_ops.calendar.replan', ['count' => $waiting]))
            ->actions(ProductionJobResource::canViewAny() ? [Action::make('jobs')->label(__('order_ops.calendar.replan_open'))->url(ProductionJobResource::getUrl('index', ['filters' => ['needs_replanning' => ['value' => '1']]]))] : [])
            ->send();
    }
}

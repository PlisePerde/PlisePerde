<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionJobs\Actions;

use App\Models\ProductionJob;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The quality photos of a job stay on the private disk; staff who may view the job download one at a time.
 */
final class QualityPhotoDownload
{
    public static function make(): Action
    {
        return Action::make('viewPhoto')
            ->label(__('job_record.photo_download'))
            ->icon(Heroicon::OutlinedPhoto)
            ->color('gray')
            ->visible(static fn (ProductionJob $record): bool => (bool) Auth::user()?->can('view', $record) && self::options($record->id) !== [])
            ->schema(static fn (ProductionJob $record): array => [Select::make('photo_id')->label(__('job_record.photo'))->options(self::options($record->id))->required()])
            ->action(static function (ProductionJob $record, array $data): StreamedResponse {
                abort_unless((bool) Auth::user()?->can('view', $record), 403);
                // The job is part of the condition, so an id of another job's photo finds nothing.
                $path = DB::table('production_qc_photos')->where('production_job_id', $record->id)->where('id', (int) $data['photo_id'])->value('path');
                abort_if($path === null || ! Storage::disk('local')->exists((string) $path), 404);

                return Storage::disk('local')->download((string) $path, $record->public_id.'-'.(int) $data['photo_id'].'.webp', ['X-Content-Type-Options' => 'nosniff']);
            });
    }

    /**
     * @return array<int, string>
     */
    private static function options(int $jobId): array
    {
        return DB::table('production_qc_photos')->where('production_job_id', $jobId)->orderBy('id')->pluck('id')
            ->values()->mapWithKeys(static fn (mixed $id, int $index): array => [(int) $id => __('job_record.photo').' '.($index + 1)])->all();
    }
}

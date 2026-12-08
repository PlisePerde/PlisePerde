<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests;

use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Returns\ReturnPhotoShelf;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download of one evidence photo of a return (IAD-17: private disk, never a public address). It shows the customer's home, so it
 * needs the return view permission and view_personal_data, and every download is audited.
 */
final class ReturnEvidenceAction
{
    public static function make(): Action
    {
        return Action::make('downloadPhoto')
            ->label(__('admin_return_card.download_photo'))
            ->icon(Heroicon::OutlinedPhoto)
            ->color('gray')
            ->visible(static fn (ReturnRequest $record): bool => self::mayDownload($record) && self::photos($record) !== [])
            ->schema(static fn (ReturnRequest $record): array => [
                Select::make('photo')->label(__('admin_return_card.photo'))->required()->options(self::options($record)),
            ])
            ->action(static function (ReturnRequest $record, array $data): StreamedResponse {
                abort_unless(self::mayDownload($record), 403);
                $path = self::photos($record)[(int) $data['photo']] ?? null;
                abort_if($path === null, 404);
                app(AuditLogger::class)->record('return', 'return_photo_viewed', 'Return photo downloaded', ['return' => $record->public_id], $record);

                return Storage::disk('local')->download($path, basename($path), ['X-Content-Type-Options' => 'nosniff']);
            });
    }

    private static function mayDownload(ReturnRequest $record): bool
    {
        $actor = Auth::user();

        return app(ReturnPhotoShelf::class)->mayView($actor instanceof User ? $actor : null, $record);
    }

    /**
     * @return list<string> only files of this return's own folder
     */
    private static function photos(ReturnRequest $record): array
    {
        return app(ReturnPhotoShelf::class)->paths($record);
    }

    /**
     * @return array<int, string>
     */
    private static function options(ReturnRequest $record): array
    {
        $options = [];

        foreach (array_keys(self::photos($record)) as $index) {
            $options[$index] = __('admin_return_card.photo_number', ['number' => $index + 1]);
        }

        return $options;
    }
}

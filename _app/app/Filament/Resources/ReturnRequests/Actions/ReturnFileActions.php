<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests\Actions;

use App\Enums\ReturnFileKind;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Returns\ReturnFiles;
use App\Settings\SecuritySettings;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Evidence files of a return: the carrier's damage report can be added (§ Sınır Durumları) and every stored file opened by staff
 * who may see the request; each download is audited.
 */
final class ReturnFileActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [self::uploadDamageReport(), self::downloadFile()];
    }

    private static function uploadDamageReport(): Action
    {
        return Action::make('uploadDamageReport')
            ->label(__('returns_admin.damage_report'))
            ->visible(static fn (ReturnRequest $record): bool => $record->status !== 'closed' && ReturnActionGuard::may($record, ReturnActionGuard::DECIDE, ReturnActionGuard::INSPECT))
            ->schema([
                FileUpload::make('report')->label(__('returns_admin.files.damage_report'))->required()->multiple()->maxFiles(config()->integer('uploads.return_evidence_max_files'))->disk('local')->directory('returns/tmp')->visibility('private')
                    ->acceptedFileTypes(app(ReturnFiles::class)->acceptedMimes(ReturnFileKind::DamageReport))->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes()),
            ])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::DECIDE, ReturnActionGuard::INSPECT);
                ReturnActionGuard::run(static fn () => app(ReturnFiles::class)->attach($record->public_id, ReturnFileKind::DamageReport, array_values(array_map(strval(...), (array) $data['report'])), $actor->id));
            });
    }

    private static function downloadFile(): Action
    {
        return Action::make('downloadFile')
            ->label(__('returns_admin.download_file'))
            ->visible(static fn (ReturnRequest $record): bool => Auth::user()?->can('view', $record) === true && DB::table('return_files')->where('return_id', $record->id)->exists())
            ->schema([
                Select::make('file')->label(__('returns_admin.file'))->required()->options(static fn (ReturnRequest $record): array => self::options($record->id)),
            ])
            ->action(static function (ReturnRequest $record, array $data): StreamedResponse {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('view', $record), 403);
                $file = DB::table('return_files')->where('return_id', $record->id)->where('id', (int) $data['file'])->first();
                abort_if($file === null || ! Storage::disk('local')->exists((string) $file->path), 404);
                app(AuditLogger::class)->record('returns', 'file_downloaded', 'Return file downloaded', ['return' => $record->public_id, 'kind' => (string) $file->kind], $record, $actor);

                return Storage::disk('local')->download((string) $file->path, $file->kind.'-'.$record->public_id.'-'.$file->id.'.'.pathinfo((string) $file->path, PATHINFO_EXTENSION), ['Content-Type' => (string) $file->mime_type]);
            });
    }

    /**
     * @return array<int, string>
     */
    private static function options(int $returnId): array
    {
        $clock = app(ShopClock::class);

        return collect(app(ReturnFiles::class)->of($returnId))->mapWithKeys(static fn (stdClass $file): array => [(int) $file->id => __('returns_admin.files.'.$file->kind).' · '.($file->created_at === null ? '' : $clock->panelDateTime((string) $file->created_at))])->all();
    }
}

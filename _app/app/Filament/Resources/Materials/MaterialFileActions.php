<?php

declare(strict_types=1);

namespace App\Filament\Resources\Materials;

use App\Filament\Support\CsvDownload;
use App\Filament\Support\SheetImportAction;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\MaterialImport;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The material list as a file, out and back in (AQ-04).
 */
final class MaterialFileActions
{
    public static function import(): Action
    {
        return SheetImportAction::make(
            'importMaterials',
            (string) __('order_ops.imports.material_help'),
            static fn (): bool => MaterialResource::canCreate(),
            static fn (string $path, string $extension): array => app(MaterialImport::class)->read($path, $extension),
            static function (string $path, string $extension): array {
                $result = app(MaterialImport::class)->apply($path, $extension);

                if ($result['written'] > 0) {
                    app(AuditLogger::class)->record('inventory', 'materials_imported', 'Materials imported', ['written' => $result['written']], null, Auth::user());
                }

                return $result;
            },
        );
    }

    public static function export(): Action
    {
        $may = static fn (): bool => MaterialResource::canViewAny() && (bool) Auth::user()?->can('export_data');

        return Action::make('exportMaterials')->label(__('order_ops.stock.export'))->color('gray')->visible($may)
            ->action(static function () use ($may): StreamedResponse {
                abort_unless($may(), 403);

                return CsvDownload::make('materials.csv', 'materials_exported', array_values(MaterialImport::headerLabels()), app(MaterialImport::class)->exportRows());
            });
    }
}

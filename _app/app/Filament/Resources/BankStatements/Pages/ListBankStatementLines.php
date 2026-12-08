<?php

declare(strict_types=1);

namespace App\Filament\Resources\BankStatements\Pages;

use App\Filament\Resources\BankStatements\BankStatementLineResource;
use App\Filament\Support\SheetImportAction;
use App\Models\User;
use App\Services\Payments\Statements\BankStatements;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

final class ListBankStatementLines extends ListRecords
{
    #[\Override]
    protected static string $resource = BankStatementLineResource::class;

    protected function getHeaderActions(): array
    {
        return [SheetImportAction::make(
            'importStatement',
            (string) __('bank_statement.import_help', ['required' => implode(', ', array_slice(array_values(config()->array('bank_statement.columns')), 0, 3)), 'optional' => (string) config('bank_statement.columns.payer')]),
            static fn (): bool => (bool) Auth::user()?->can('approve_bank_transfer'),
            static fn (string $path, string $extension): array => app(BankStatements::class)->preview($path, $extension),
            static function (string $path, string $extension): array {
                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);

                return app(BankStatements::class)->import($path, $extension, $actor);
            },
        )];
    }
}

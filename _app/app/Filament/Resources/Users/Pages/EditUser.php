<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\ActivityLogs\AuditLogResource;
use App\Filament\Resources\Users\Actions\StaffAccountActions;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\Identity\StaffAccountChanges;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;

final class EditUser extends EditRecord
{
    #[\Override]
    protected static string $resource = UserResource::class;

    /** @var array{name: string, email: string, password: string, roles: list<string>}|null */
    private ?array $accountBeforeSave = null;

    protected function getHeaderActions(): array
    {
        return [
            StaffAccountActions::suspend(), StaffAccountActions::reactivate(), StaffAccountActions::sendPasswordLink(), StaffAccountActions::resetMfa(), StaffAccountActions::closeSessions(),
            Action::make('history')->label(__('order_ops.sessions.history'))->color('gray')->visible(static fn (): bool => AuditLogResource::canViewAny())
                ->url(fn (): string => AuditLogResource::getUrl('index', ['filters' => ['causer' => ['value' => (string) $this->getRecord()->getAttribute('public_id')]]])),
        ];
    }

    /**
     * Runs before validation, so the roles are read before the relationship field writes them.
     */
    protected function beforeValidate(): void
    {
        $record = $this->getRecord();

        if ($record instanceof User) {
            $this->accountBeforeSave = app(StaffAccountChanges::class)->snapshot($record);
        }
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if ($record instanceof User && $this->accountBeforeSave !== null) {
            app(StaffAccountChanges::class)->record($record->refresh(), $this->accountBeforeSave, (string) Filament::getCurrentOrDefaultPanel()?->getUrl());
        }
    }
}

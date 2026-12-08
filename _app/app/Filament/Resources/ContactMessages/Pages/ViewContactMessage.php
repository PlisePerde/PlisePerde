<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use App\Services\Audit\AuditLogger;
use Filament\Resources\Pages\ViewRecord;

/**
 * Opening a message shows personal data, so each opening is audited after the authorization check (KVG-26).
 */
final class ViewContactMessage extends ViewRecord
{
    #[\Override]
    protected static string $resource = ContactMessageResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $message = $this->getRecord();
        assert($message instanceof ContactMessage);
        app(AuditLogger::class)->record('contact', 'viewed', 'Contact message opened', ['message' => $message->public_id], $message);
    }

    protected function getHeaderActions(): array
    {
        return ContactMessageResource::actions();
    }
}

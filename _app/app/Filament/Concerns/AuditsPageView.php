<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Services\Audit\AuditLogger;

/**
 * Writes an audit entry whenever a page that shows personal data is opened (KVKK access trail).
 *
 * Livewire calls `mountAuditsPageView()` as a trait mount hook, after the page's own `mount()` has loaded the record.
 */
trait AuditsPageView
{
    /**
     * The audit log name the view entry is written to.
     */
    abstract protected function auditLogName(): string;

    public function mountAuditsPageView(): void
    {
        $record = $this->getRecord();

        app(AuditLogger::class)->record(
            $this->auditLogName(),
            'viewed',
            'Record page opened',
            ['record' => $record->getAttribute('public_id') ?? $record->getKey()],
            $record,
        );
    }
}

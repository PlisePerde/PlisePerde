<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BackupType;
use App\Services\Backup\BackupDestinations;
use App\Services\Backup\BackupFile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('backup:list')]
#[Description('List the archives of the three backup types on every destination')]
final class BackupList extends Command
{
    public function handle(BackupDestinations $destinations): int
    {
        $rows = [];

        foreach (BackupType::cases() as $type) {
            foreach ($destinations->list($type) as $file) {
                $rows[] = $this->row($file);
            }
        }

        $this->table(['Type', 'Destination', 'Archive', 'Size (bytes)', 'Created (UTC)'], $rows);

        return self::SUCCESS;
    }

    /**
     * @return list<string|int>
     */
    private function row(BackupFile $file): array
    {
        return [$file->type->value, $file->destination, basename($file->path), $file->sizeBytes, $file->createdAt->format('Y-m-d H:i:s')];
    }
}

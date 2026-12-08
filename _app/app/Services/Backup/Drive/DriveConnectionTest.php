<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use Throwable;

/**
 * Lists the Drive folder with the stored credentials: nothing is uploaded or changed (CK-04).
 */
final readonly class DriveConnectionTest
{
    public function __construct(private DriveStoreFactory $stores) {}

    /**
     * @return string|null why it failed, in the panel's words; null when the folder could be read
     */
    public function problem(): ?string
    {
        try {
            $this->stores->make()->list();
        } catch (Throwable $exception) {
            report($exception);

            return DriveErrorText::of($exception->getMessage());
        }

        return null;
    }
}

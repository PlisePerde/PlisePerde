<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Services\Backup\BackupException;

/**
 * The folder id or the credentials are missing or unreadable; the message names the setting, never its value.
 */
final class DriveNotConfigured extends BackupException {}

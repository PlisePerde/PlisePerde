<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\ServerCheck;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:server-check')]
#[Description('Verify this host against docs/10-operations/hosting-plesk.md section 3 (PHP, extensions, ICU, MySQL, tools)')]
final class OpsServerCheck extends Command
{
    public function handle(ServerCheck $check): int
    {
        $rows = $check->run();
        $this->table(['Check', 'Status', 'Detail'], $rows);

        return in_array('fail', array_column($rows, 'status'), true) ? self::FAILURE : self::SUCCESS;
    }
}

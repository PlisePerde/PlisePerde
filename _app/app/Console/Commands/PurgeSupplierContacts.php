<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\SupplierContactPurger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('privacy:purge-supplier-contacts')]
#[Description('Remove the contact person of inactive suppliers once the retention period after the relationship has passed')]
final class PurgeSupplierContacts extends Command
{
    public function handle(SupplierContactPurger $purger): int
    {
        $this->components->info("Removed the contact person of {$purger->purge()} supplier(s).");

        return self::SUCCESS;
    }
}

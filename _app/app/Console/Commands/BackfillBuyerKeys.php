<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Segments\BuyerKeys;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('orders:backfill-buyer-keys')]
#[Description('Create the one-way buyer keys of orders whose contact row is still readable (KMP-19); safe to repeat')]
final class BackfillBuyerKeys extends Command
{
    private const int CHUNK = 500;

    public function handle(BuyerKeys $keys): int
    {
        $orders = 0;

        DB::table('order_contacts')->whereNull('anonymized_at')->orderBy('id')->chunkById(self::CHUNK, function ($contacts) use ($keys, &$orders): void {
            foreach ($contacts as $contact) {
                $keys->record((int) $contact->order_id, $contact->email, $contact->phone);
                $orders++;
            }
        });

        $this->components->info("Buyer keys checked for {$orders} orders.");

        return self::SUCCESS;
    }
}

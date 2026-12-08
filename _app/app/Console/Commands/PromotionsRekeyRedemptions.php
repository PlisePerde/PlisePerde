<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Promotions\PromotionCustomerKey;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Moves redemption rows to the current keyed identity (MIG-15): batched by primary key, repeatable, and it only rewrites a row
 * whose digests differ. Rows whose order contact was already anonymised keep their stored digest.
 */
#[Signature('promotions:rekey-redemptions {--chunk=1000} {--after=0 : Resume after this redemption id}')]
#[Description('Rewrite promotion redemption customer keys with the current keyed identity')]
final class PromotionsRekeyRedemptions extends Command
{
    public function handle(): int
    {
        $after = (int) $this->option('after');
        $chunk = max(1, (int) $this->option('chunk'));
        $moved = 0;

        while (true) {
            $rows = DB::table('promotion_redemptions as r')->join('orders as o', 'o.id', '=', 'r.order_id')
                ->leftJoin('order_contacts as c', 'c.order_id', '=', 'o.id')->where('r.id', '>', $after)->orderBy('r.id')->limit($chunk)
                ->get(['r.id', 'r.customer_key', 'o.user_id', 'c.email', 'c.phone', 'c.anonymized_at']);

            if ($rows->isEmpty()) {
                break;
            }

            foreach ($rows as $row) {
                $after = (int) $row->id;

                if ($row->anonymized_at !== null || ($row->user_id === null && $row->email === null)) {
                    continue;
                }

                $key = PromotionCustomerKey::of($row->user_id === null ? null : (int) $row->user_id, $row->email, $row->phone);

                if ($row->customer_key === $key) {
                    continue;
                }

                $moved += DB::table('promotion_redemptions')->where('id', $row->id)->where('customer_key', $row->customer_key)
                    ->update(['customer_key' => $key]);
            }

            $this->line("checkpoint: --after={$after}");
        }

        $this->components->info("Rekeyed {$moved} redemption(s).");

        return self::SUCCESS;
    }
}

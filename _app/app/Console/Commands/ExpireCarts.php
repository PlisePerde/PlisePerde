<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\CartStatus;
use App\Models\Cart;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('carts:expire')]
#[Description('Mark open carts past their lifetime as expired')]
final class ExpireCarts extends Command
{
    public function handle(): int
    {
        $count = Cart::query()
            ->where('status', CartStatus::Active)
            ->where('expires_at', '<', now())
            ->update(['status' => CartStatus::Expired]);

        $this->components->info("Expired {$count} carts.");

        return self::SUCCESS;
    }
}

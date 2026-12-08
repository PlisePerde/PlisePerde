<?php

declare(strict_types=1);

namespace App\Services\Store\Preview;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The records a styleguide preview is drawn from. Everything happens inside one database transaction that is rolled back, so
 * looking at a mail or a document never leaves a row behind. Local use only.
 */
final class SampleRecords
{
    private bool $open = false;

    private ?Order $order = null;

    private ?Shipment $shipment = null;

    public function __construct(private readonly SampleOrderMaker $maker) {}

    /**
     * Runs a callback with sample data in place and rolls everything back afterwards.
     *
     * @template T
     *
     * @param  \Closure(self): T  $callback
     * @return T
     */
    public function within(\Closure $callback): mixed
    {
        DB::beginTransaction();
        $this->open = true;

        try {
            return $callback($this);
        } finally {
            $this->open = false;
            $this->order = null;
            $this->shipment = null;
            DB::rollBack();
        }
    }

    /**
     * A placed order with its lines, made by the storefront's own checkout code.
     */
    public function order(): Order
    {
        $this->assertOpen();

        if (! $this->order instanceof Order) {
            $this->order = $this->maker->place();
        }

        return $this->order;
    }

    /**
     * The customer of the sample order.
     */
    public function user(): User
    {
        $this->assertOpen();

        return User::query()->findOrFail($this->order()->user_id);
    }

    /**
     * A shipment of the sample order, made through the packing screen's own service.
     */
    public function shipment(): Shipment
    {
        $this->assertOpen();

        return $this->shipment ??= $this->maker->ship($this->order());
    }

    public function product(): Product
    {
        $this->assertOpen();

        $line = $this->order()->items->first();

        return ($line instanceof OrderItem ? Product::query()->find($line->product_id) : null) ?? Product::query()->orderBy('id')->firstOrFail();
    }

    public function post(): ?Post
    {
        $this->assertOpen();

        return Post::query()->orderBy('id')->first();
    }

    private function assertOpen(): void
    {
        if (! $this->open) {
            throw new \LogicException('Sample records are only available inside within().');
        }
    }
}

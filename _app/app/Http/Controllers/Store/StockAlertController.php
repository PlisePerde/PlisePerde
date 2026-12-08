<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Automations\BackInStockService;
use Illuminate\Contracts\View\View;

/**
 * Confirm and cancel pages of a stock notification (OTM-21, OTM-25). The link only shows a page; the POST changes state,
 * so a mail scanner that opens the link cannot confirm or cancel anything.
 */
final readonly class StockAlertController
{
    public function __construct(private BackInStockService $service) {}

    public function showConfirm(string $token): View
    {
        return $this->page('confirm', $this->service->exists($token, 'confirm'));
    }

    public function confirm(string $token): View
    {
        return $this->result('confirmed', $this->service->confirm($token));
    }

    public function showCancel(string $token): View
    {
        return $this->page('cancel', $this->service->exists($token, 'cancel'));
    }

    public function cancel(string $token): View
    {
        return $this->result('cancelled', $this->service->cancelByToken($token));
    }

    private function page(string $kind, bool $valid): View
    {
        abort_unless($valid, 404);

        return view('store.stock-alert', ['kind' => $kind, 'message' => null]);
    }

    private function result(string $key, bool $done): View
    {
        abort_unless($done, 404);

        return view('store.stock-alert', ['kind' => null, 'message' => __('store.stock_alert.'.$key)]);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps the label a carrier issued (KRG-26) on the private disk, one file per shipment public id. There is no public URL:
 * the file is read only through ShipmentLabels after a permission check. Only PDF bytes are kept.
 */
final readonly class ShipmentLabelStore
{
    private const string PDF_SIGNATURE = '%PDF-';

    /**
     * Fetches and keeps the carrier label once; a later call for a kept label does not ask the carrier again.
     */
    public function capture(string $publicId, ShippingProvider $carrier, string $trackingNumber): void
    {
        if ($this->has($publicId)) {
            return;
        }

        $label = $carrier->label($trackingNumber);

        if ($label === null || ! str_starts_with($label, self::PDF_SIGNATURE)) {
            return;
        }

        $this->disk()->put($this->path($publicId), $label);
    }

    public function has(string $publicId): bool
    {
        return $this->disk()->exists($this->path($publicId));
    }

    public function read(string $publicId): ?string
    {
        return $this->disk()->get($this->path($publicId));
    }

    private function path(string $publicId): string
    {
        return config()->string('shipping.label_directory').'/'.$publicId.'.pdf';
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config()->string('shipping.label_disk'));
    }
}

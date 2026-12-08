<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class ReturnSettings extends Settings
{
    public ?int $withdrawal_days = null;

    /** Who pays the return postage inside the withdrawal window: `free` (the shop) or `customer`; empty while not decided (SD-31). */
    public ?string $return_fees = null;

    /** Where a return parcel is sent (TD-188); empty falls back to the business address. */
    public ?string $return_address = null;

    /** The carrier the customer is asked to use for the return parcel; empty names none. */
    public ?string $return_carrier = null;

    public ?int $defect_report_days = null;

    public ?int $shipment_wait_days = null;

    /** The shortest warranty months a policy may give: the statutory minimum once the lawyer confirms it (IAD-64, Q-14). */
    public ?int $min_warranty_months = null;

    public int $min_description_chars;

    public int $max_photos;

    public ?int $max_video_kilobytes = null;

    /** The labelled two step withdrawal button on the order page and the footer link to it (H-01). */
    public bool $online_withdrawal_enabled;

    /** One free remake of a wrongly measured made-to-measure line (G-01); the limits and the wording are the shop's. */
    public bool $measure_guarantee_enabled;

    /** Days after delivery in which the guarantee may be used. */
    public ?int $measure_guarantee_days = null;

    /** Most pieces of one order it covers; empty means no limit. */
    public ?int $measure_guarantee_max_units = null;

    /** @phpstan-var array<string, string> conditions and exclusions per language */
    public array $measure_guarantee_terms;

    public static function group(): string
    {
        return 'returns';
    }
}

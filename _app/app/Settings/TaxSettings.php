<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class TaxSettings extends Settings
{
    public bool $prices_include_tax;

    public bool $show_vat_notice;

    /** VAT words beside prices on product, catalogue and showroom pages; the cart and checkout follow `show_vat_notice` alone. */
    public bool $show_vat_notice_in_catalog;

    /** Beside a price listed "+ VAT", also print the amount with VAT. */
    public bool $show_gross_beside_net;

    public static function group(): string
    {
        return 'tax';
    }
}

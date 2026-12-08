<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Who pays customs duties, import taxes and clearance fees of a delivery abroad (`legal.import_charges_payer`, copied onto the
 * order as `orders.import_charges_payer`).
 */
enum ImportChargesPayer: string
{
    case Customer = 'customer';
    case Seller = 'seller';
}

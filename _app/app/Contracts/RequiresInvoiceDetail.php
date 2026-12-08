<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Marks an integrator that cuts the document from the buyer and the lines (a real one), so the request is built in full
 * and an order that cannot be expressed exactly is refused before any call.
 */
interface RequiresInvoiceDetail {}

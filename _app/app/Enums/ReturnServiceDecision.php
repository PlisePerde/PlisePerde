<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What happens to the money of a service line with a return (`return_items.service_decision`, IAD-41).
 */
enum ReturnServiceDecision: string
{
    case Refund = 'refund';
    case Keep = 'keep';
}

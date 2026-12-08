<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Services\Documents\DocumentIdentity;
use App\Settings\ReturnSettings;

/**
 * Where and with whom the customer sends a return parcel (TD-188): the return address and carrier the shop typed in the return
 * settings; with no return address typed, the business address of the documents (never an empty instruction).
 */
final readonly class ReturnDestination
{
    public function __construct(private ReturnSettings $settings, private DocumentIdentity $identity) {}

    public function address(): ?string
    {
        $typed = $this->settings->return_address === null ? '' : trim($this->settings->return_address);

        if ($typed !== '') {
            return $typed;
        }

        $business = $this->identity->sender();

        return $business === [] ? null : implode(', ', $business);
    }

    public function carrier(): ?string
    {
        $carrier = $this->settings->return_carrier === null ? '' : trim($this->settings->return_carrier);

        return $carrier === '' ? null : $carrier;
    }
}

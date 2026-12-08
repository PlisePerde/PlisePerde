<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The services the shop offers, one page each on the Our Services hub (spec 082). The order of the cases is the order of the
 * hub's cards until an editor sets another on the screen. The name of a service, the kind of service it is for the structured
 * data and the line of facts beside the page are language strings (`store.service_offerings.keys`, `service_types`, `facts`).
 */
enum ServiceOfferingKey: string implements HasLabel
{
    use HasTranslatedLabel;
    case Sample = 'sample';
    case Survey = 'survey';
    case Measurement = 'measurement';
    case Installation = 'installation';
    case Project = 'project';

    public static function labelGroup(): string
    {
        return 'store.service_offerings.keys';
    }

    /**
     * The kind of service the structured data names for this page.
     */
    public function serviceType(): string
    {
        return (string) __('store.service_offerings.service_types.'.$this->value);
    }

    /**
     * The named route of the form or page this service leads to: the sample list, the appointment form or the contact page.
     */
    public function routeName(): string
    {
        return match ($this) {
            self::Sample => 'samples',
            self::Survey, self::Measurement, self::Installation => 'appointment.request',
            self::Project => 'contact',
        };
    }
}

<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('contact.phone_display', '0540 336 3873');
        $this->migrator->add('contact.phone_e164', '+905403363873');
        $this->migrator->add('contact.whatsapp_e164', '+905403363873');
        $this->migrator->add('contact.email', 'info@pliseperde.com');
        $this->migrator->add('contact.address_neighbourhood', 'Esenyalı');
        $this->migrator->add('contact.address_street', 'Edebali Cd. No:13/C');
        $this->migrator->add('contact.address_postal_code', '34903');
        $this->migrator->add('contact.address_district', 'Pendik');
        $this->migrator->add('contact.address_city', 'İstanbul');
        $this->migrator->add('contact.address_country', 'TR');
        $this->migrator->add('contact.latitude', '40.868069');
        $this->migrator->add('contact.longitude', '29.301002');
        $this->migrator->add('contact.maps_share_url', 'https://share.google/gkFPmuuHIxSBvYhQX');
        $this->migrator->add('contact.maps_url', 'https://maps.app.goo.gl/P8GxcG96MerfsWQ87');
        $this->migrator->add('contact.google_place_id');
        $this->migrator->add('contact.opening_hours', [
            'mon' => [
                ['08:00', '18:00'],
            ],
            'tue' => [
                ['08:00', '18:00'],
            ],
            'wed' => [
                ['08:00', '18:00'],
            ],
            'thu' => [
                ['08:00', '18:00'],
            ],
            'fri' => [
                ['08:00', '18:00'],
            ],
            'sat' => [
                ['10:00', '18:00'],
            ],
            'sun' => [
                ['10:00', '15:00'],
            ],
        ]);
        $this->migrator->add('contact.special_hours', []);
        $this->migrator->add('contact.holiday_notice', []);
        $this->migrator->add('contact.showroom_info', []);
    }
};

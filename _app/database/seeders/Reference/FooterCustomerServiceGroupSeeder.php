<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The eighth footer group, "Müşteri Hizmetleri": the sign-in and account pages of the customer panel and the shop's own pages for
 * orders, favourites and appointments. The heading is plain text. The panel addresses are
 * written as they are in each language when the group is added.
 */
final class FooterCustomerServiceGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Müşteri Hizmetleri', 'en' => 'Customer Service', 'de' => 'Kundenservice', 'fr' => 'Service client', 'nl' => 'Klantenservice'];
    }

    protected function hubSlug(): ?string
    {
        return null;
    }

    protected function entries(): array
    {
        return [
            ['panel' => 'login', 'title' => 'store_header.account.sign_in'],
            ['panel' => 'register', 'title' => 'store_header.account.register'],
            ['panel' => 'account', 'title' => 'customer.account.title'],
            ['panel' => 'orders', 'title' => 'customer.orders.title'],
            ['route' => 'order.lookup', 'title' => 'store.lookup.title'],
            ['panel' => 'windows', 'title' => 'customer.windows.title'],
            ['route' => 'favorites', 'title' => 'store.favorites.title'],
            ['panel' => 'service_requests', 'title' => 'customer.service.title'],
            ['route' => 'appointment.request', 'title' => 'store.appointment.title'],
        ];
    }

    protected function position(): int
    {
        return 7;
    }
}

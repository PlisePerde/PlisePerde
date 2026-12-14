<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The ninth footer group, "Sözleşmelerimiz": the heading leads to the group page of the legal documents and below it come the seven contracts and terms. A language
 * in which the group page or a document has no published version has no link to it.
 */
final class FooterContractsGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Sözleşmelerimiz', 'en' => 'Contracts', 'de' => 'Verträge', 'fr' => 'Contrats', 'nl' => 'Overeenkomsten'];
    }

    protected function hubSlug(): ?string
    {
        return null;
    }

    protected function hubLegalCode(): string
    {
        return 'contracts_index';
    }

    protected function entries(): array
    {
        return [
            ['legal' => 'terms_of_use'],
            ['legal' => 'distance_sales_contract'],
            ['legal' => 'preliminary_information_form'],
            ['legal' => 'site_terms'],
            ['legal' => 'order_terms'],
            ['legal' => 'installation_terms'],
            ['legal' => 'measurement_info'],
        ];
    }

    protected function position(): int
    {
        return 8;
    }
}

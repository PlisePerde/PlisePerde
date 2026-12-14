<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The tenth footer group, "Politikalarımız": the heading leads to the group page of the legal documents and below it come the eleven policies and notices. A language
 * in which the group page or a document has no published version has no link to it.
 */
final class FooterPoliciesGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Politikalarımız', 'en' => 'Policies', 'de' => 'Richtlinien', 'fr' => 'Politiques', 'nl' => 'Beleid'];
    }

    protected function hubSlug(): ?string
    {
        return null;
    }

    protected function hubLegalCode(): string
    {
        return 'policies_index';
    }

    protected function entries(): array
    {
        return [
            ['legal' => 'return_policy'],
            ['legal' => 'delivery_policy'],
            ['legal' => 'international_delivery_policy'],
            ['legal' => 'payment_policy'],
            ['legal' => 'warranty_policy'],
            ['legal' => 'imprint'],
            ['legal' => 'privacy_policy'],
            ['legal' => 'kvkk_notice'],
            ['legal' => 'cookie_policy'],
            ['legal' => 'explicit_consent_text'],
            ['legal' => 'marketing_consent_text'],
        ];
    }

    protected function position(): int
    {
        return 9;
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The legal document catalogue (docs/08-legal/legal-pages.md). Only the distance sales contract and the preliminary
 * information form are accepted with an order; the texts themselves are written, reviewed and published in the panel.
 */
final class LegalDocumentSeeder extends Seeder
{
    private const array DOCUMENTS = [
        'distance_sales_contract' => true,
        'preliminary_information_form' => true,
        'kvkk_notice' => false,
        'cookie_policy' => false,
        'return_policy' => false,
        'delivery_policy' => false,
        'privacy_policy' => false,
        'terms_of_use' => false,
        'imprint' => false,
        'marketing_consent_text' => false,
        'contracts_index' => false,
        'policies_index' => false,
        'site_terms' => false,
        'order_terms' => false,
        'installation_terms' => false,
        'measurement_info' => false,
        'international_delivery_policy' => false,
        'payment_policy' => false,
        'warranty_policy' => false,
        'explicit_consent_text' => false,
    ];

    public function run(): void
    {
        foreach (self::DOCUMENTS as $code => $requiresAcceptance) {
            // A row that exists is the owner's: its acceptance flag and its creation time are never written again by a deploy.
            DB::table('legal_documents')->insertOrIgnore(['code_key' => $code, 'requires_order_acceptance' => $requiresAcceptance, 'updated_at' => now(), 'created_at' => now()]);
        }
    }
}

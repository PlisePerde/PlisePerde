<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\LegalVersionStatus;
use App\Services\Legal\LegalPlaceholders;
use App\Services\Legal\PlaceholderApproval;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the lorem ipsum placeholder of the imprint page (Impressum, Mentions légales, Yasal Bilgilendirme…) in every
 * language until the real texts arrive (Q-121, user decision 27.11.2026). The seller data lines are filled from the
 * settings, so only the lorem ipsum paragraphs are placeholders. A language that already has any version of the imprint
 * is left alone, so a real text is never overwritten and the seeder can be repeated. The approval columns never claim a
 * lawyer: the approver reads "Onaysız yer tutucu" and the note says so (ADR 0150); the launch check blocks go-live while it stays.
 */
final class ImprintPlaceholderSeeder extends Seeder
{
    private const string DOCUMENT = 'imprint';

    private const string APPROVAL_NOTE = 'Hukukçu onayı değildir: gerçek metin gelene dek yayımlanan yer tutucu (ADR 0150, Q-121). ops:launch-check yer tutucu yayında kaldıkça canlıya çıkışı engeller.';

    private const string LOREM = 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.';

    /** @var array<string, array{company: string, address: string, phone: string, email: string, registry: string, tax: string}> field labels per language */
    private const array LABELS = [
        'tr' => ['company' => 'Ticaret unvanı', 'address' => 'Adres', 'phone' => 'Telefon', 'email' => 'E-posta', 'registry' => 'Ticaret sicil no', 'tax' => 'Vergi no'],
        'en' => ['company' => 'Company name', 'address' => 'Address', 'phone' => 'Phone', 'email' => 'Email', 'registry' => 'Trade register no.', 'tax' => 'Tax no.'],
        'de' => ['company' => 'Firmenname', 'address' => 'Anschrift', 'phone' => 'Telefon', 'email' => 'E-Mail', 'registry' => 'Handelsregisternummer', 'tax' => 'Steuernummer'],
        'fr' => ['company' => 'Raison sociale', 'address' => 'Adresse', 'phone' => 'Téléphone', 'email' => 'E-mail', 'registry' => 'Numéro RCS', 'tax' => 'Numéro de TVA'],
        'nl' => ['company' => 'Bedrijfsnaam', 'address' => 'Adres', 'phone' => 'Telefoon', 'email' => 'E-mail', 'registry' => 'KvK-nummer', 'tax' => 'Btw-nummer'],
    ];

    public function run(): void
    {
        $documentId = DB::table('legal_documents')->where('code_key', self::DOCUMENT)->value('id');

        if ($documentId === null) {
            return;
        }

        foreach (DB::table('locales')->whereIn('code', array_keys(self::LABELS))->pluck('code') as $locale) {
            $locale = (string) $locale;

            if (DB::table('legal_document_versions')->where('legal_document_id', $documentId)->where('locale', $locale)->exists()) {
                continue;
            }

            $body = $this->body($locale);
            LegalPlaceholders::assertKnown($body);
            $now = now();

            DB::table('legal_document_versions')->insert([
                'legal_document_id' => $documentId, 'locale' => $locale, 'version_no' => 1, 'body' => $body, 'content_hash' => hash('sha256', $body), 'status' => LegalVersionStatus::Published->value,
                'published_key' => $documentId.':'.$locale, 'drafted_by' => 'human', 'approver_name' => PlaceholderApproval::APPROVER, 'approval_note' => self::APPROVAL_NOTE, 'approved_at' => $now, 'effective_at' => $now,
                'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    private function body(string $locale): string
    {
        $labels = self::LABELS[$locale];
        $details = implode("\n", [
            $labels['company'].': {seller.title}',
            $labels['address'].': {seller.address}',
            $labels['phone'].': {seller.phone}',
            $labels['email'].': {seller.email}',
            $labels['registry'].': {seller.trade_registry}',
            $labels['tax'].': {seller.tax_number}',
        ]);

        return self::LOREM."\n\n".$details."\n\n".self::LOREM;
    }
}

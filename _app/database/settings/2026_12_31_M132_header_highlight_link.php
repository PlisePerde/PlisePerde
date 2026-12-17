<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The highlighted link at the end of the header's main menu and in the mobile menu (user decision 17.12.2026, ADR-0828): its text and a
 * path of this site per language. An empty text or path hides it in that language.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.header_highlight_text', ['tr' => 'Ücretsiz Numune', 'en' => 'Free Sample', 'de' => 'Kostenloses Muster', 'fr' => 'Échantillon gratuit', 'nl' => 'Gratis Staal']);
        $this->migrator->add('appearance.header_highlight_link', ['tr' => '/kumas-numunesi/', 'en' => '/en/fabric-sample/', 'de' => '/de/stoffmuster-2/', 'fr' => '/fr/echantillon-de-tissu/', 'nl' => '/nl/stofstaal/']);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.header_highlight_text');
        $this->migrator->delete('appearance.header_highlight_link');
    }
};

<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The Google rating badge of the footer (14.12.2026): the score and the number of reviews of the shop's Google business profile are
 * typed in the panel, the badge links to the profile. The starting values are the profile's today; they are changed in the contact settings.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('contact.google_rating', '5.0');
        $this->migrator->add('contact.google_review_count', 30);
        $this->migrator->add('contact.google_reviews_url', 'https://maps.app.goo.gl/2sYtGUuro4dS5niJ9');
    }

    public function down(): void
    {
        $this->migrator->delete('contact.google_rating');
        $this->migrator->delete('contact.google_review_count');
        $this->migrator->delete('contact.google_reviews_url');
    }
};

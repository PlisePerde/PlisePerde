<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * What the search reads beside products, which popular searches the panel pins or hides and what the empty search box offers
 * (spec 070, ADR-0752).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('search.content_types', ['categories', 'pages', 'store', 'posts', 'faq', 'legal']);
        $this->migrator->add('search.popular_pinned', []);
        $this->migrator->add('search.popular_hidden', []);
        $this->migrator->add('search.idle_product_count', 4);
        $this->migrator->add('search.idle_category_count', 6);
    }

    public function down(): void
    {
        foreach (['content_types', 'popular_pinned', 'popular_hidden', 'idle_product_count', 'idle_category_count'] as $name) {
            $this->migrator->delete('search.'.$name);
        }
    }
};

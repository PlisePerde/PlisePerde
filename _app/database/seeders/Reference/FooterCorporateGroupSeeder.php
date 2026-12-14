<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The seventh footer group, "Kurumsal": the corporate page, its company pages, the contact page and the blog. It keeps the sixth place free for the group that comes before it.
 */
final class FooterCorporateGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Kurumsal', 'en' => 'Company', 'de' => 'Unternehmen', 'fr' => 'Entreprise', 'nl' => 'Bedrijf'];
    }

    protected function hubSlug(): string
    {
        return 'kurumsal';
    }

    protected function entries(): array
    {
        return [
            'hakkimizda',
            'referanslarimiz',
            'plise-perde-bayilik',
            'banka-hesaplari',
            'galeri',
            ['route' => 'contact', 'title' => 'contact_page.title'],
            ['route' => 'blog', 'title' => 'store.blog.title'],
            'sikca-sorulan-sorular',
            'katalog',
        ];
    }

    protected function position(): int
    {
        return 6;
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use App\Filament\Schemas\SeoSection;
use App\Filament\Schemas\StorePageTextsSection;
use App\Services\Content\StorePageTexts;
use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\Services\Seo\SeoMetadataStore;
use App\ValueObjects\SeoTarget;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;

/**
 * The SEO screen of a fixed storefront page that carries a guide below its tool (spec 101): the guide's heading and text per language,
 * then the page's SEO fields, saved together like the Blog SEO screen.
 */
abstract class SeoStorePageWithText extends SeoRoutePage
{
    /** A `StorePageTexts::PAGES` key, which is also the page's `store_pages.php` key. */
    abstract protected static function page(): string;

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill(['texts' => app(StorePageTexts::class)->state(static::page())]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([StorePageTextsSection::make(), SeoSection::make(static::routeKey())->collapsed(false)])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        // getState() checks every rule, the SEO fields' too. Those fields are never part of dehydrated state, so they are read raw;
        // the guide is read dehydrated, where its rich text is HTML again (its raw state is an editor document).
        /** @var array<string, mixed> $texts */
        $texts = $this->form->getState();
        /** @var array<string, mixed> $state */
        $state = $this->form->getRawState();
        app(SeoMetadataStore::class)->save(SeoTarget::route(static::routeKey()), (array) ($state['seo'] ?? []));
        app(StorePageTexts::class)->save(static::page(), (array) ($texts['texts'] ?? []));

        Notification::make()->success()->title(__('seo_panel.routes.saved'))->send();
    }

    protected static function siteUrl(): string
    {
        return app(StorePages::class)->path(static::page(), app(Locales::class)->default()->code);
    }

    protected static function routeKey(): string
    {
        return SeoTarget::STORE_PAGE_PREFIX.static::page();
    }
}

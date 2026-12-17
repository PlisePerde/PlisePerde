<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Schemas\BlogPageTextsSection;
use App\Filament\Schemas\SeoSection;
use App\Services\Content\BlogPageTexts;
use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\Services\Seo\SeoMetadataStore;
use App\ValueObjects\SeoTarget;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * The Blog SEO screen (spec 093): the search title and description of the blog index, and beside them the words of the page that are not
 * a post (the introduction, the trust block and the one next step), per language.
 */
final class SeoBlogIndexPage extends SeoRoutePage
{
    use ShowsMenuTabs;

    #[\Override]
    protected static ?string $slug = 'seo-blog-index';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);

        $this->form->fill(['texts' => app(BlogPageTexts::class)->state()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([BlogPageTextsSection::make(), SeoSection::make(self::routeKey())->collapsed(false)])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);

        // getState() checks every rule, the SEO fields' too. Those fields are never part of dehydrated state, so they are read raw;
        // the page texts are read dehydrated, where the rich guide below the list is HTML again (its raw state is an editor document).
        /** @var array<string, mixed> $texts */
        $texts = $this->form->getState();
        /** @var array<string, mixed> $state */
        $state = $this->form->getRawState();
        app(SeoMetadataStore::class)->save(SeoTarget::route(self::routeKey()), (array) ($state['seo'] ?? []));
        app(BlogPageTexts::class)->save((array) ($texts['texts'] ?? []));

        Notification::make()->success()->title(__('seo_panel.routes.saved'))->send();
    }

    protected static function siteUrl(): string
    {
        return app(StorePages::class)->path('blog', app(Locales::class)->default()->code);
    }

    protected static function routeKey(): string
    {
        return SeoTarget::ROUTE_BLOG_INDEX;
    }
}

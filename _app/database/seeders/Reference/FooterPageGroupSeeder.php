<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Models\Slug;
use App\Services\Legal\LegalPages;
use App\Services\Routing\CustomerPanelPaths;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * A footer group made of pages: the heading leads to a hub page, below it come the links of the group, in every language. The links follow the pages: a title or an address changed
 * on a page changes here too. A link is a page (its Turkish address), a page of the shop's own routes (`['route' => key, 'title' => language key]`)
 * a page of the customer panel (`['panel' => key of config/urls.php, 'title' => language key]`)
 * or a legal document (`['legal' => document code of config/legal.php]`), written as the address it has in each language when the group is added.
 */
abstract class FooterPageGroupSeeder extends Seeder
{
    /**
     * @return array<string, string> the heading of the group per language
     */
    abstract protected function headings(): array;

    /** The Turkish address of the page the heading leads to; null keeps the heading plain text. */
    abstract protected function hubSlug(): ?string;

    /** The code of the legal document the heading leads to, when the hub is a legal page rather than a page of the content; null otherwise. */
    protected function hubLegalCode(): ?string
    {
        return null;
    }

    /**
     * @return list<string|array{route: string, title: string}|array{panel: string, title: string}|array{legal: string}> the links of the group in order: a Turkish page address, a route of the shop, a page of the customer panel or a legal document
     */
    abstract protected function entries(): array;

    /** The menu the group goes into: the primary footer menu unless a subclass places it elsewhere (spec 099: the top bar). */
    protected function location(): MenuLocation
    {
        return MenuLocation::FooterPrimary;
    }

    /** The place among the footer groups, counted from 0; null puts the group last. */
    protected function position(): ?int
    {
        return null;
    }

    public function run(): void
    {
        $hub = $this->hubSlug() === null ? null : $this->pageId($this->hubSlug());

        if ($this->hubSlug() !== null && $hub === null) {
            return;
        }

        $writer = new FooterGroupWriter;

        foreach ($this->headings() as $locale => $heading) {
            $legalHub = $this->hubLegalCode() === null ? null : app(LegalPages::class)->link($this->hubLegalCode(), $locale);

            if ($this->hubLegalCode() !== null && $legalHub === null) {
                continue;
            }

            $links = [];

            foreach ($this->entries() as $entry) {
                $link = $this->link($entry, $locale);

                if ($link !== null) {
                    $links[] = $link;
                }
            }

            if ($links === []) {
                continue;
            }

            $headingTarget = $legalHub !== null ? ['kind' => MenuLinkKind::Url, 'target' => $legalHub['url']] : ($hub === null ? null : ['kind' => MenuLinkKind::Page, 'target' => $hub]);

            $writer->write($locale, $heading, $headingTarget, $links, $this->position(), $this->location());
        }
    }

    /**
     * @param  string|array{route: string, title: string}|array{panel: string, title: string}|array{legal: string}  $entry
     * @return array{label: string, kind: MenuLinkKind, target: int|string}|null
     */
    private function link(string|array $entry, string $locale): ?array
    {
        if (is_array($entry) && isset($entry['legal'])) {
            $legal = app(LegalPages::class)->link($entry['legal'], $locale);

            return $legal === null ? null : ['label' => $legal['label'], 'kind' => MenuLinkKind::Url, 'target' => $legal['url']];
        }

        if (is_array($entry) && isset($entry['panel'])) {
            return ['label' => (string) trans($entry['title'], [], $locale), 'kind' => MenuLinkKind::Url, 'target' => app(CustomerPanelPaths::class)->path($entry['panel'], $locale)];
        }

        if (is_array($entry)) {
            return ['label' => (string) trans($entry['title'], [], $locale), 'kind' => MenuLinkKind::Route, 'target' => $entry['route']];
        }

        $pageId = $this->pageId($entry);
        $title = $pageId === null ? null : DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->value('title');

        return is_string($title) && $title !== '' ? ['label' => $title, 'kind' => MenuLinkKind::Page, 'target' => $pageId] : null;
    }

    private function pageId(string $slug): ?int
    {
        $id = Slug::query()->where('locale', 'tr')->where('slug', $slug)->value('page_id');

        return $id === null ? null : (int) $id;
    }
}

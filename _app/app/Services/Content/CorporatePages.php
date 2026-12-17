<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\CorporatePageKey;
use App\Enums\InfoPageKey;
use App\Enums\PublicationStatus;
use App\Models\CorporatePage;
use App\Models\InfoPage;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Legal\LegalPages;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Settings\PaymentSettings;

/**
 * The corporate pages as a short list (spec 090): the hub shows one card per member (`config/corporate_hub.php`) and a corporate page names the
 * hub as its parent. Everything here reads the stored pages, so a title or summary changed on a page changes its card, its structured data
 * and its breadcrumb at once; a member that is not published and ready in the language shown is never linked.
 *
 * @phpstan-type Link array{name: string, summary: string|null, url: string, path: string}
 * @phpstan-type Crumb array{name: string, url: string}
 * @phpstan-type Account array{bank_name: string, account_holder: string, iban: string, currency_code: string}
 */
final class CorporatePages
{
    public function __construct(private ContentUrl $urls, private StorePages $routes, private LegalPages $legal, private PaymentSettings $payments) {}

    /**
     * The key of a corporate page; null for any other page.
     */
    public function keyOf(Page $page): ?CorporatePageKey
    {
        return in_array($page->kind, Page::CORPORATE_KINDS, true) ? CorporatePage::query()->where('page_id', $page->id)->first()?->corporate_key : null;
    }

    /**
     * One corporate page as a link (its title, summary and address), or null while it is not published and ready in the language.
     *
     * @return Link|null
     */
    public function link(CorporatePageKey $key, string $locale): ?array
    {
        return $this->pageLink($this->pageOfKey($key), $locale);
    }

    /**
     * The hub's cards, in the order of `config/corporate_hub.php`.
     *
     * @return list<Link>
     */
    public function cards(string $locale): array
    {
        $cards = [];

        foreach (config()->array('corporate_hub.members') as $member) {
            $card = $this->card((array) $member, $locale);

            if ($card !== null) {
                $cards[] = $card;
            }
        }

        return $cards;
    }

    /**
     * The hub as the parent step of a corporate page's breadcrumb, or null while it is not published and ready in the language.
     *
     * @return Crumb|null
     */
    public function hubCrumb(string $locale): ?array
    {
        $link = $this->pageLink($this->pageOfKey(CorporatePageKey::Hub), $locale);

        return $link === null ? null : ['name' => $link['name'], 'url' => $link['url']];
    }

    /**
     * The accounts named in the payment settings, as the Bank Accounts page lists them; the page draws nothing while there are none.
     *
     * @return list<Account>
     */
    public function bankAccounts(): array
    {
        $accounts = [];

        foreach ($this->payments->bank_transfer_accounts as $account) {
            if (is_array($account) && is_string($account['bank_name'] ?? null) && is_string($account['account_holder'] ?? null) && is_string($account['iban'] ?? null) && is_string($account['currency_code'] ?? null)) {
                $accounts[] = ['bank_name' => $account['bank_name'], 'account_holder' => $account['account_holder'], 'iban' => $account['iban'], 'currency_code' => $account['currency_code']];
            }
        }

        return $accounts;
    }

    /**
     * The address of the dealership page (the application form is on it) in the language; null while the page is not shown in that language.
     */
    public function dealershipPath(string $locale): ?string
    {
        return $this->pageLink($this->pageOfKey(CorporatePageKey::Dealership), $locale)['path'] ?? null;
    }

    /**
     * @param  array<array-key, mixed>  $member
     * @return Link|null
     */
    private function card(array $member, string $locale): ?array
    {
        if (isset($member['corporate'])) {
            return $this->pageLink($this->pageOfKey(CorporatePageKey::from((string) $member['corporate'])), $locale);
        }

        if (isset($member['info'])) {
            $page = InfoPage::query()->where('info_key', InfoPageKey::from((string) $member['info'])->value)->first()?->page;

            return $this->pageLink($page, $locale);
        }

        if (isset($member['legal'])) {
            $link = $this->legal->link((string) $member['legal'], $locale);

            $slug = $this->legal->slug((string) $member['legal'], $locale);

            return $link === null || $slug === null ? null : ['name' => $link['label'], 'summary' => (string) __('store.legal.descriptions.'.$member['legal'], [], $locale), 'url' => $this->urls->absolute($slug, $locale), 'path' => $link['url']];
        }

        if (isset($member['route'])) {
            $key = (string) $member['route'];
            $path = $this->routes->path($key, $locale);

            return ['name' => (string) __('store.corporate.routes.'.$key.'.name', [], $locale), 'summary' => (string) __('store.corporate.routes.'.$key.'.summary', [], $locale), 'url' => $this->routes->url($key, [], $locale), 'path' => $path];
        }

        return null;
    }

    private function pageOfKey(CorporatePageKey $key): ?Page
    {
        return CorporatePage::query()->where('corporate_key', $key->value)->first()?->page;
    }

    /**
     * @return Link|null
     */
    private function pageLink(?Page $page, string $locale): ?array
    {
        if (! $page instanceof Page || $page->status !== PublicationStatus::Published) {
            return null;
        }

        $translation = $page->translation($locale);
        $slug = Slug::query()->where('locale', $locale)->where('page_id', $page->id)->value('slug');

        return $translation instanceof PageTranslation && $translation->is_ready && is_string($slug)
            ? ['name' => $translation->title, 'summary' => $translation->summary, 'url' => $this->urls->absolute($slug, $locale), 'path' => $this->urls->path($slug, $locale)]
            : null;
    }
}

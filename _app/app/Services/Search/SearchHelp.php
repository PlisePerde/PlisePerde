<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Routing\StorePages;
use App\Services\Store\NewArrivals;
use App\Settings\AppearanceSettings;
use App\Settings\ContactSettings;
use App\Settings\SearchSettings;
use Illuminate\Support\Facades\DB;

/**
 * The help a search without results offers instead of a dead end (ARA-48): popular searches, best-selling products (the
 * newest ones while nothing has sold) and the shop's WhatsApp, phone and e-mail from the contact settings.
 */
final readonly class SearchHelp
{
    private const int PRODUCTS = 4;

    private const int POPULAR_FALLBACK = 6;

    private const int CANDIDATES = 16;

    public function __construct(
        private PopularSearches $popular,
        private NewArrivals $cards,
        private StorePages $pages,
        private WhatsAppChatLink $chat,
        private ContactSettings $contact,
        private SearchSettings $settings,
        private AppearanceSettings $appearance,
    ) {}

    /**
     * @return array{popular: list<array{name: string, url: string}>, products: list<array<string, mixed>>, whatsapp: string|null, phone: array{label: string, url: string}|null, email: string|null}
     */
    public function for(string $locale): array
    {
        $limit = (int) ($this->settings->suggest_limit_per_group['popular'] ?? self::POPULAR_FALLBACK);

        return [
            'popular' => array_map(fn (string $term): array => ['name' => $term, 'url' => $this->pages->url('search', ['q' => $term], $locale)], $this->popular->for($locale, $limit)),
            'products' => $this->bestSellers($locale),
            'whatsapp' => $this->chat->canOpen($this->contact->whatsapp_e164) ? $this->chat->to($this->contact->whatsapp_e164) : null,
            'phone' => $this->contact->phone_e164 === '' ? null : ['label' => $this->contact->phone_display === '' ? $this->contact->phone_e164 : $this->contact->phone_display, 'url' => 'tel:'.$this->contact->phone_e164],
            'email' => $this->contact->email === '' ? null : $this->contact->email,
        ];
    }

    /**
     * The best-selling products, the newest ones while nothing has sold.
     *
     * @return list<array<string, mixed>>
     */
    public function bestSellers(string $locale, int $limit = self::PRODUCTS): array
    {
        $days = $this->appearance->best_seller_period_days ?? config()->integer('listing.best_seller_default_days');
        $ranked = DB::table('order_items')->whereNotNull('product_id')->where('created_at', '>=', now()->subDays($days))
            ->groupBy('product_id')->selectRaw('product_id, sum(quantity) as units')->orderByDesc('units')->orderBy('product_id')->limit(self::CANDIDATES)->pluck('product_id')->map(intval(...))->all();
        $products = Product::query()->whereIn('id', $ranked)->where('status', PublicationStatus::Published)->get()->sortBy(static fn (Product $product): int => (int) array_search($product->id, $ranked, true))->values();
        $cards = $this->cards->forProducts($products, $locale, $limit);

        return $cards !== [] ? $cards : array_slice($this->cards->latest($locale), 0, $limit);
    }
}

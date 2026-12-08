<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Actions\Regions\SelectRegion;
use App\Http\Requests\Store\SelectRegionRequest;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Routing\StorePages;
use Illuminate\Http\RedirectResponse;

/**
 * The region selector in the header (BLG-07). A technical form endpoint, so it has no trailing slash; it goes back to the page
 * the visitor came from.
 */
final readonly class RegionController
{
    public function __construct(private SelectRegion $select, private ListingParams $params, private StorePages $pages) {}

    public function __invoke(SelectRegionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->select->handle($validated['country']);

        return redirect()->to($this->withoutPriceFilter($this->returnAddress($request)));
    }

    /**
     * The page the visitor stood on: the address the form carries (it survives a stripped Referer and follows filters changed
     * without a page load), else the Referer; an address of another host (a forged or foreign Referer) is never followed (G-03).
     */
    private function returnAddress(SelectRegionRequest $request): string
    {
        $path = $request->returnPath();

        if ($path !== null) {
            return $request->getSchemeAndHttpHost().$path;
        }

        $previous = url()->previous();

        return parse_url($previous, PHP_URL_HOST) === $request->getHost() ? $previous : $this->pages->url('home');
    }

    /**
     * A price range means nothing after the currency changed, so the listing's min and max leave the address (listing-filters.md §7).
     * Every other part of the address stays exactly as it was; it is edited as text, not rebuilt by the URL generator.
     */
    private function withoutPriceFilter(string $url): string
    {
        $fragment = (string) strstr($url, '#');
        $withoutFragment = substr($url, 0, strlen($url) - strlen($fragment));
        $search = (string) strstr($withoutFragment, '?');
        $address = substr($withoutFragment, 0, strlen($withoutFragment) - strlen($search));
        $query = substr($search, 1);
        $priceNames = [];

        foreach (array_keys(config()->array('wizard.query')) as $locale) {
            $priceNames[] = $this->params->name('min', $locale);
            $priceNames[] = $this->params->name('max', $locale);
        }

        $kept = array_filter(explode('&', $query), static fn (string $pair): bool => $pair !== '' && ! in_array(urldecode(explode('=', $pair, 2)[0]), $priceNames, true));

        return $address.($kept === [] ? '' : '?'.implode('&', $kept)).$fragment;
    }
}

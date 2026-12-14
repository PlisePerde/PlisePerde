<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Settings\GeneralSettings;

/**
 * The shop's apps as `MobileApplication` nodes, so search engines know the shop has an app (14.12.2026). A store is written only while
 * its https address is typed in the panel; the `#` placeholder before the apps are published writes nothing. No rating or price is
 * stated: the shop has no store reviews to quote and the price belongs to the store listing.
 */
final readonly class MobileApplicationNode
{
    private const array STORES = ['ios' => 'iOS', 'android' => 'Android'];

    public function __construct(private SchemaContext $context, private GeneralSettings $general) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function nodes(): array
    {
        $links = ['ios' => trim((string) $this->general->app_store_link), 'android' => trim((string) $this->general->google_play_link)];
        $nodes = [];

        foreach (self::STORES as $key => $system) {
            if (! str_starts_with($links[$key], 'https://')) {
                continue;
            }

            $nodes[] = [
                '@type' => 'MobileApplication',
                'name' => $this->general->app_short_name !== '' ? $this->general->app_short_name : $this->general->brand_name,
                'operatingSystem' => $system,
                'applicationCategory' => 'ShoppingApplication',
                'downloadUrl' => $links[$key],
                'installUrl' => $links[$key],
                'publisher' => ['@id' => $this->context->organizationId()],
            ];
        }

        return $nodes;
    }
}

<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class AppearanceSettings extends Settings
{
    public bool $announcement_enabled;

    /** @phpstan-var array<string, string> */
    public array $announcement_text;

    /** When the bar starts and stops showing, on the shop's own clock (`Y-m-d H:i`); empty means no limit. */
    public ?string $announcement_starts_at = null;

    public ?string $announcement_ends_at = null;

    /** @phpstan-var array<string, string> per language, a path of this site the bar leads to */
    public array $announcement_link;

    /** @phpstan-var array<string, string> per language, the text of the highlighted link at the end of the header menu (ADR-0828) */
    public array $header_highlight_text;

    /** @phpstan-var array<string, string> per language, a path of this site the highlighted link leads to */
    public array $header_highlight_link;

    public int $products_per_page;

    /** Product cards in a row until the shopper picks a number (ADR-0761). */
    public int $listing_columns;

    /**
     * The filter groups of a category listing that has no setup of its own, in order (LST-19, spec 096).
     *
     * @phpstan-var list<array{key: string, open: bool, visible: bool}>
     */
    public array $listing_filters = [];

    /** @phpstan-var array<int|string, mixed>|null */
    public ?array $product_card_options = null;

    public ?bool $show_low_stock_badge = null;

    public ?int $best_seller_period_days = null;

    /** @phpstan-var array<int|string, mixed>|null */
    public ?array $back_in_stock_visibility = null;

    public int $install_prompt_dismiss_days;

    /** The brand colour as #rrggbb; browser bar, app icons, panels and e-mails follow it (ADR-0765). */
    public string $brand_colour;

    /** Whether the unread count of the bell is also written on the icon of the installed app (ADR-0768). */
    public bool $app_badge_enabled;

    /** Whether a television browser gets the large focus ring, wide margins and remote control keys (ADR-0768). */
    public bool $tv_mode_enabled;

    /** Whether the main menu opens the products of a category under its item (ADR-0769). */
    public bool $menu_products_enabled;

    /** How many products the menu panel of a category lists, at most (ADR-0769). */
    public int $menu_products_limit;

    public bool $product_share_enabled;

    public bool $product_sections_folded;

    public bool $recently_viewed_everywhere;

    public bool $card_swatches_enabled;

    public bool $card_second_image_enabled;

    public bool $announcement_dismissible;

    public bool $footer_hours_enabled;

    public bool $footer_newsletter_enabled;

    /** @phpstan-var list<int|string> library files shown as payment and trust marks */
    public array $payment_mark_media_ids;

    public int $similar_products_count;

    /** How many recently viewed products the visitor's browser remembers and the list shows. */
    public int $recently_viewed_count;

    /** The product page says "low stock" when this many pieces or fewer can still be made; 0 turns it off. */
    public int $low_stock_threshold;

    /** How long a newly published product carries the "new" badge. */
    public int $new_badge_days;

    /** @phpstan-var array<string, string> the "Made to Measure" badge's words per language; empty keeps the language file's */
    public array $made_to_measure_badge_text;

    /** @phpstan-var array<string, string> the "New" badge's words per language; empty keeps the language file's */
    public array $new_badge_text;

    public static function group(): string
    {
        return 'appearance';
    }
}

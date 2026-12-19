<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The nine single information pages (spec 087, the video page spec 110). The order of the cases is the order of their menu entries. Each is one page on
 * its own screen, with no hub; the frequently asked questions page is the `faq` page that already existed. The name of a page
 * is a language string (`admin.info_pages.keys`).
 */
enum InfoPageKey: string implements HasLabel
{
    use HasTranslatedLabel;
    case Faq = 'faq';
    case Features = 'features';
    case PriceCalculator = 'price_calculator';
    case Prices = 'prices';
    case Colours = 'colours';
    case Varieties = 'varieties';
    case Models = 'models';
    case Reviews = 'reviews';
    case Videos = 'videos';

    public static function labelGroup(): string
    {
        return 'admin.info_pages.keys';
    }

    /**
     * The seed file of the page: `database/seeders/data/info-pages/{file}.json`.
     */
    public function file(): string
    {
        return str_replace('_', '-', $this->value);
    }
}

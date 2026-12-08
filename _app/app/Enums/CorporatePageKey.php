<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Which corporate page a CMS page is (spec 090). The hub lists the others in the order of the cases after it. The name of a page is a
 * language string (`admin.corporate.keys`).
 */
enum CorporatePageKey: string implements HasLabel
{
    use HasTranslatedLabel;
    case Hub = 'hub';
    case About = 'about';
    case References = 'references';
    case Gallery = 'gallery';
    case Sustainability = 'sustainability';
    case ChildSafety = 'child_safety';
    case Dealership = 'dealership';
    case BankAccounts = 'bank_accounts';

    public static function labelGroup(): string
    {
        return 'admin.corporate.keys';
    }

    /**
     * The seed file of the page: `database/seeders/data/corporate/{file}.json`.
     */
    public function file(): string
    {
        return str_replace('_', '-', $this->value);
    }
}

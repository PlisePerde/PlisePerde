<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Filament\Schemas\TranslationTabs;
use App\Models\Locale;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

/**
 * The customer-facing title of a coupon or campaign in every active language; all of them are required (KMP-03).
 */
final class PromotionTextFields
{
    public const int TITLE_MAX = 150;

    public static function section(): Section
    {
        return TranslationTabs::languages(static fn (Locale $locale): array => [
            TextInput::make('titles.'.$locale->code)->label(__('campaigns.title'))->required()->maxLength(self::TITLE_MAX)->columnSpanFull(),
        ], __('campaigns.titles'))->description(__('campaigns.titles_help'));
    }
}

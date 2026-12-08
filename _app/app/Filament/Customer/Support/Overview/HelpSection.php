<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support\Overview;

use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Icon;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

/**
 * How to reach the shop (all from the contact settings): one ruled row per channel, the whole row is the link, then the opening
 * hours as days beside hours. With nothing set there is no card.
 */
final readonly class HelpSection
{
    /**
     * @param  array{whatsapp_url: string|null, phone_display: string, phone_e164: string, email: string, hour_rows: list<array{days: string, hours: string}>}|null  $help
     */
    public static function make(?array $help): ?Section
    {
        if ($help === null) {
            return null;
        }

        $channels = array_values(array_filter([
            $help['whatsapp_url'] ? self::channel('whatsapp', Heroicon::OutlinedChatBubbleLeftRight, __('account_dashboard.help.whatsapp_name'), __('account_dashboard.help.whatsapp'), $help['whatsapp_url'], true) : null,
            $help['phone_e164'] !== '' ? self::channel('phone', Heroicon::OutlinedPhone, __('account_dashboard.help.phone'), $help['phone_display'], 'tel:'.$help['phone_e164']) : null,
            $help['email'] !== '' ? self::channel('email', Heroicon::OutlinedEnvelope, __('account_dashboard.help.email'), $help['email'], 'mailto:'.$help['email']) : null,
        ]));

        return Section::make(__('account_dashboard.help.title'))->description(__('account_dashboard.help.subtitle'))->extraAttributes(['data-help-card' => true])->schema([
            ...($channels === [] ? [] : [Group::make($channels)->extraAttributes(['class' => 'account-channels'])]),
            ...($help['hour_rows'] === [] ? [] : [
                Group::make([
                    Text::make(__('account_dashboard.help.hours'))->weight(FontWeight::SemiBold),
                    ...array_map(static fn (array $row): Group => Group::make([
                        Text::make($row['days'])->color('gray'),
                        Text::make($row['hours'])->weight(FontWeight::Medium),
                    ])->extraAttributes(['class' => 'account-hours-row']), $help['hour_rows']),
                ])->extraAttributes(['class' => 'account-hours']),
            ]),
        ]);
    }

    private static function channel(string $key, Heroicon $icon, string $name, string $value, string $url, bool $newTab = false): Group
    {
        return Group::make([
            Icon::make($icon)->color('primary'),
            Group::make([
                Text::make($name)->color('gray'),
                Actions::make([Action::make($key)->label($value)->url($url, shouldOpenInNewTab: $newTab)->color('gray')->link()]),
            ]),
            Icon::make($newTab ? Heroicon::OutlinedArrowTopRightOnSquare : Heroicon::OutlinedChevronRight)->color('gray'),
        ])->extraAttributes(['class' => 'account-channel']);
    }
}

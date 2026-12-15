<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support\Overview;

use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Icon;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

/**
 * The account checklist: how far it is, what is done, and for each open step why it is worth doing and a button that goes there.
 * The first open step carries the filled button. A finished account has no card.
 */
final readonly class ProfileCompletionSection
{
    /**
     * @param  array{percent: int, steps: list<array{key: string, done: bool, label: string, benefit: string, url: string}>}  $profile
     */
    public static function make(array $profile): ?Section
    {
        if ($profile['percent'] >= 100) {
            return null;
        }

        $done = count(array_filter($profile['steps'], static fn (array $step): bool => $step['done']));
        $next = array_find($profile['steps'], static fn (array $step): bool => ! $step['done'])['key'] ?? null;

        return Section::make(__('account_dashboard.profile.title'))
            ->description(__('account_dashboard.profile.progress', ['done' => $done, 'total' => count($profile['steps'])]))
            ->extraAttributes(['data-profile-completion' => true])
            ->schema([
                View::make('filament.customer.account.progress')->viewData([
                    'percent' => $profile['percent'],
                    'label' => __('account_dashboard.profile.percent', ['percent' => $profile['percent']]),
                ]),
                Group::make(array_map(static fn (array $step): Group => self::step($step, $step['key'] === $next), $profile['steps']))
                    ->extraAttributes(['class' => 'account-checklist']),
            ]);
    }

    /**
     * @param  array{key: string, done: bool, label: string, benefit: string, url: string}  $step
     */
    private static function step(array $step, bool $isNext): Group
    {
        return Group::make([
            Icon::make($step['done'] ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedPlusCircle)->color($step['done'] ? 'success' : 'primary'),
            Group::make([
                Text::make($step['label'])->weight($step['done'] ? null : FontWeight::Medium)->color($step['done'] ? 'gray' : null),
                ...($step['done']
                    ? [Text::make(__('account_dashboard.profile.done'))->color('success')]
                    : [
                        Text::make($step['benefit'])->color('gray'),
                        Actions::make([
                            Action::make('complete_'.$step['key'])->label(__('account_dashboard.profile.complete'))->url($step['url'])
                                ->extraAttributes(['aria-label' => __('account_dashboard.profile.complete').': '.$step['label']])
                                ->outlined(! $isNext)->button(),
                        ]),
                    ]),
            ]),
        ])->extraAttributes(['class' => 'account-check', 'data-done' => $step['done'] ? 'true' : 'false']);
    }
}

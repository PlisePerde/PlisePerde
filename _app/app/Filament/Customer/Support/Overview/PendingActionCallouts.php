<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support\Overview;

use Filament\Actions\Action;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;

/**
 * What waits for the member, one callout each with its next step.
 */
final readonly class PendingActionCallouts
{
    /**
     * @param  list<array{key: string, tone: string, title: string, detail: string|null, url: string, label: string}>  $actions
     * @return list<Callout>
     */
    public static function make(array $actions): array
    {
        return array_map(static fn (array $action): Callout => Callout::make($action['title'])
            ->description($action['detail'])
            ->status($action['tone'] === 'warning' ? 'warning' : 'info')
            ->icon($action['tone'] === 'warning' ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedBell)
            ->extraAttributes(['data-action' => $action['key']])
            ->actions([Action::make('pending_'.$action['key'])->label($action['label'])->url($action['url'])->button()]), $actions);
    }
}

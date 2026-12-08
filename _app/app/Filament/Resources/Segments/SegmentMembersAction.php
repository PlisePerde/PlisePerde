<?php

declare(strict_types=1);

namespace App\Filament\Resources\Segments;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Segment;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Segments\SegmentUsage;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\Facades\Auth;
use stdClass;

/**
 * The customers of a segment, for those who may see personal data; nothing is exported (BJ-01).
 */
final class SegmentMembersAction
{
    public static function make(): Action
    {
        return Action::make('members')
            ->label(__('order_ops.segment.members'))
            ->color('gray')
            ->visible(static fn (Segment $record): bool => self::mayRead($record))
            ->slideOver()
            ->modalSubmitAction(false)
            ->schema(static function (Segment $record): array {
                abort_unless(self::mayRead($record), 403);
                $usage = app(SegmentUsage::class);
                $rows = array_map(static function (stdClass $member): array {
                    $user = User::query()->find($member->id);

                    return [
                        'name' => (string) $member->name,
                        'url' => $user instanceof User && CustomerResource::canView($user) ? CustomerResource::getUrl('view', ['record' => $user]) : null,
                        'computed' => app(ShopClock::class)->panelDateTime((string) $member->computed_at),
                    ];
                }, $usage->members($record->id));

                return [
                    TextEntry::make('count')->label(__('segments.members'))->state($usage->memberCount($record->id)),
                    $rows === []
                        ? TextEntry::make('none')->hiddenLabel()->state(__('order_ops.material.none'))
                        : RepeatableEntry::make('rows')->hiddenLabel()->state($rows)
                            ->table([TableColumn::make(__('order_ops.segment.name')), TableColumn::make(__('segments.last_computed'))])
                            ->schema([TextEntry::make('name')->url(static fn (TextEntry $component): ?string => data_get($component->getContainer()->getConstantState(), 'url')), TextEntry::make('computed')]),
                ];
            });
    }

    private static function mayRead(Segment $segment): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('view', $segment) && $user->can('view_personal_data');
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use App\Models\User;
use App\Services\Seo\SeoFindingAcknowledgements;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * Marking a finding as intended and opening it again (CA-03); both need `acknowledge_seo_findings`, checked again inside.
 */
final class SeoFindingActions
{
    private const string PERMISSION = 'acknowledge_seo_findings';

    /**
     * @param  Closure(): mixed  $changed  tells the other widgets of the page
     * @return list<Action>
     */
    public static function make(Closure $changed): array
    {
        $may = static fn (): bool => (bool) Auth::user()?->can(self::PERMISSION);

        return [
            Action::make('acknowledge')->label(__('content_followups.seo.acknowledge'))->color('gray')
                ->visible(static fn (array $record): bool => $record['reason'] === null && $may())
                ->modalDescription(__('content_followups.seo.acknowledge_help'))
                ->schema([Textarea::make('reason')->label(__('content_followups.seo.reason'))->required()->maxLength(500)])
                ->action(static function (array $record, array $data) use ($changed): void {
                    app(SeoFindingAcknowledgements::class)->acknowledge((string) $record['key'], (string) $data['reason'], self::actor());
                    $changed();
                    Notification::make()->success()->title(__('content_followups.seo.acknowledged_done'))->send();
                }),
            Action::make('revoke')->label(__('content_followups.seo.revoke'))->color('warning')
                ->visible(static fn (array $record): bool => $record['reason'] !== null && $may())
                ->requiresConfirmation()->modalDescription(__('content_followups.seo.revoke_help'))
                ->action(static function (array $record) use ($changed): void {
                    app(SeoFindingAcknowledgements::class)->revoke((string) $record['key'], self::actor());
                    $changed();
                    Notification::make()->success()->title(__('content_followups.seo.revoked_done'))->send();
                }),
        ];
    }

    private static function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can(self::PERMISSION), 403);

        return $user;
    }
}

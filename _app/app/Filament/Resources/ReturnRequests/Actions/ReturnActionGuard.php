<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests\Actions;

use App\Exceptions\Payments\RefundNotAllowedException;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\ReturnRequest;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * The one authorization and result rule of every return action: seeing a button is never the guard — each action asks again
 * inside, for `update` on the record and for the special permission of its step (returns-warranty.md §7).
 */
final class ReturnActionGuard
{
    /** The office decision permission, and the physical receipt and inspection one. */
    public const string DECIDE = 'decide_return';

    public const string INSPECT = 'inspect_return';

    public const string REFUND = 'process_refund';

    /**
     * Whether the signed-in member may take a step that needs any one of these permissions on this record.
     */
    public static function may(ReturnRequest $record, string ...$anyOf): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->can('update', $record)) {
            return false;
        }

        return array_any($anyOf, fn (string $permission) => $user->can($permission));
    }

    public static function actor(ReturnRequest $record, string ...$anyOf): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && self::may($record, ...$anyOf), 403);

        return $user;
    }

    /**
     * Runs a domain step and shows its result; a refused step is explained in the panel language.
     *
     * @param  callable(): mixed  $step
     */
    public static function run(callable $step, ?string $success = null): bool
    {
        try {
            $step();
        } catch (ReturnRequestException|RefundNotAllowedException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();

            return false;
        }

        Notification::make()->title($success ?? __('admin.returns.updated'))->success()->send();

        return true;
    }
}

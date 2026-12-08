<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\StaffRole;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Exceptions\Payments\RefundNotAllowedException;
use App\Exceptions\Shipping\ShipmentNotAllowedException;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * What every order page action shares: the signed-in staff member, the fresh order and one way to report the outcome. Visibility
 * is not authorization, so each action asks its own condition again inside its body through `authorize()`.
 */
final class OrderPageAction
{
    public static function actor(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public static function allows(string $permission): bool
    {
        return (bool) self::actor()?->can($permission);
    }

    /**
     * @param  list<StaffRole>  $roles
     */
    public static function hasRole(array $roles): bool
    {
        return (bool) self::actor()?->hasAnyRole(array_map(static fn (StaffRole $role): string => $role->value, $roles));
    }

    /**
     * The staff member who may run the action now; anything else is refused with 403.
     */
    public static function authorize(ViewOrder $page, bool $condition): User
    {
        $actor = self::actor();
        abort_unless($actor instanceof User && $condition && $actor->can('view', $page->orderModel()), 403);

        return $actor;
    }

    /**
     * Runs a service step; a refusal of the service is shown to the person instead of an error page.
     *
     * @param  callable(Order): string  $step  returns the success message
     */
    public static function run(ViewOrder $page, callable $step): void
    {
        try {
            $message = $step($page->orderModel());
        } catch (RefundNotAllowedException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();

            return;
        } catch (InvalidOrderTransitionException|ShipmentNotAllowedException|InsufficientStockException|InvalidArgumentException $exception) {
            report($exception);
            Notification::make()->title((string) __('order_ops.actions.refused'))->danger()->send();

            return;
        }

        $page->forgetOrder();
        Notification::make()->title($message)->success()->send();
    }
}

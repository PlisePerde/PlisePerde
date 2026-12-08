<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\StaffRole;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\InstallationTeams\InstallationTeamResource;
use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\OptionGroups\OptionGroupResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\ShippingCarriers\ShippingCarrierResource;
use App\Filament\Resources\Suppliers\SupplierResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Category;
use App\Models\InstallationTeam;
use App\Models\Material;
use App\Models\User;
use App\Services\Shipping\OrderShipments;
use Closure;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Illuminate\Support\Facades\DB;

/**
 * The empty state of a form that depends on another list: instead of an empty select box, a notice says what to add first
 * and links to the creating screen (menu order principle: definitions before the workflow that uses them).
 */
final class MissingPrerequisite
{
    public static function supplier(): Callout
    {
        return self::callout('supplier', SupplierResource::class);
    }

    public static function material(): Callout
    {
        return self::callout('material', MaterialResource::class);
    }

    public static function category(): Callout
    {
        return self::callout('category', CategoryResource::class);
    }

    public static function team(): Callout
    {
        return self::callout('team', InstallationTeamResource::class);
    }

    public static function product(): Callout
    {
        return self::callout('product', ProductResource::class);
    }

    public static function carrier(): Callout
    {
        return self::callout('carrier', ShippingCarrierResource::class);
    }

    public static function optionGroup(): Callout
    {
        return self::callout('option_group', OptionGroupResource::class);
    }

    public static function installer(): Callout
    {
        return self::callout('installer', UserResource::class);
    }

    public static function hasSupplier(): bool
    {
        return DB::table('suppliers')->where('is_active', true)->exists();
    }

    public static function hasMaterial(): bool
    {
        return Material::query()->where('is_active', true)->exists();
    }

    public static function hasCategory(): bool
    {
        return Category::query()->exists();
    }

    public static function hasTeam(): bool
    {
        return InstallationTeam::query()->where('is_active', true)->exists();
    }

    public static function hasProduct(): bool
    {
        return DB::table('products')->exists();
    }

    public static function hasCarrier(): bool
    {
        return app(OrderShipments::class)->carrierOptions() !== [];
    }

    public static function hasOptionGroup(): bool
    {
        return DB::table('option_groups')->exists();
    }

    public static function hasInstaller(): bool
    {
        return User::query()->role(StaffRole::Installer->value)->exists();
    }

    /**
     * A modal action that shows the notice and no submit button while the list it depends on is empty.
     *
     * @param  list<mixed>  $fields
     */
    public static function guardAction(Action $action, Closure $has, Callout $notice, array $fields): Action
    {
        return self::guard($action, [[$has, $notice]], $fields);
    }

    /**
     * The same for several lists: the first empty one is shown, in the order given (the order the work needs them).
     *
     * @param  list<array{0: Closure, 1: Callout}>  $checks
     * @param  list<mixed>  $fields
     */
    public static function guard(Action $action, array $checks, array $fields): Action
    {
        $missing = static function () use ($checks): ?Callout {
            foreach ($checks as [$has, $notice]) {
                if (! $has()) {
                    return $notice;
                }
            }

            return null;
        };

        return $action
            ->schema(static fn (): array => ($notice = $missing()) instanceof Callout ? [$notice] : $fields)
            ->modalSubmitAction(static fn (Action $action): Action|false => $missing() instanceof Callout ? false : $action);
    }

    /**
     * @param  class-string<resource>  $resource
     */
    private static function callout(string $key, string $resource): Callout
    {
        return Callout::make((string) __('admin_prerequisites.'.$key.'.heading'))
            ->description((string) __('admin_prerequisites.'.$key.'.description'))
            ->warning()
            ->columnSpanFull()
            ->actions($resource::canCreate() ? [
                Action::make($key.'Create')->label((string) __('admin_prerequisites.'.$key.'.action'))->url($resource::getUrl('create'))->color('primary'),
            ] : []);
    }
}

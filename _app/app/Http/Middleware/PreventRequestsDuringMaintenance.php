<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Maintenance\MaintenanceSwitch;
use App\Services\Maintenance\StaffBypass;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as FrameworkMiddleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maintenance mode with staff access (Q-115, user decision 27.11.2026; CRW-10 for everybody else).
 *
 * Maintenance is on when `artisan down` is active or the panel switch `maintenance.enabled` is set.
 * Visitors get the framework's 503 with Retry-After. The admin panel and the sign-in page stay reachable so staff can
 * sign in; a browser holding the staff bypass cookie is let through, and after the request has run the session must
 * really belong to staff, otherwise the 503 replaces the answer. The class name is the one `artisan down` looks for,
 * so the open paths also reach the pre-rendered maintenance page.
 */
final class PreventRequestsDuringMaintenance extends FrameworkMiddleware
{
    public function __construct(Application $app, private readonly StaffBypass $bypass, private readonly MaintenanceSwitch $switch)
    {
        parent::__construct($app);
    }

    /**
     * @param  Request  $request
     */
    public function handle($request, Closure $next): mixed
    {
        if ($this->inExceptArray($request)) {
            return $next($request);
        }

        if (! $this->app->maintenanceMode()->active() && ! $this->switch->isOn()) {
            $response = $next($request);

            // Staff pick the cookie up while they work in the panel, so it is already there when maintenance starts.
            if ($response instanceof Response && $this->bypass->isPanelPath($request)) {
                $this->bypass->refreshStaffCookie($request, $response);
            }

            return $response;
        }

        if ($this->bypass->isLivewireAsset($request)) {
            return $next($request);
        }

        if ($this->bypass->isOpenPath($request)) {
            return $this->throughOpenPath($request, $next);
        }

        if ($this->bypass->hasStaffCookie($request)) {
            return $this->throughForStaff($request, $next);
        }

        if ($this->bypass->isLoginLivewireUpdate($request) && $this->bypass->hasLoginPass($request)) {
            return $this->withStaffCookie($request, $next($request));
        }

        return $this->refuse($request);
    }

    /**
     * The framework's exclusions plus the paths staff need to sign in; `artisan down` stores them in the down file.
     *
     * @return array<int, string>
     */
    public function getExcludedPaths(): array
    {
        return array_values(array_unique(array_filter([...parent::getExcludedPaths(), ...$this->bypass->openPaths(), $this->bypass->livewirePath(), ...$this->bypass->livewireAssetPaths()])));
    }

    /**
     * Inside the middleware only the framework's own exclusions (the health route) skip the check: the sign-in paths
     * and the Livewire endpoint are handled above with their own conditions.
     *
     * @param  Request  $request
     */
    protected function inExceptArray($request): bool
    {
        return array_any(parent::getExcludedPaths(), static fn (string $except): bool => $request->is($except === '/' ? $except : trim($except, '/')));
    }

    /**
     * @param  Request  $request
     */
    private function throughOpenPath($request, Closure $next): mixed
    {
        $response = $this->withStaffCookie($request, $next($request));

        if ($response instanceof Response) {
            $this->bypass->attachLoginPass($request, $response);
        }

        return $response;
    }

    /**
     * The cookie opened the door; the session decides. Anyone who is not signed-in staff gets the maintenance answer.
     *
     * @param  Request  $request
     */
    private function throughForStaff($request, Closure $next): mixed
    {
        $response = $next($request);

        if ($this->bypass->currentUserIsStaff()) {
            return $this->withStaffCookie($request, $response);
        }

        return $this->refuse($request);
    }

    /**
     * The maintenance answer: the framework's own one while `artisan down` is active (pre-rendered page or 503 exception, without
     * its bypass checks), otherwise the same 503 exception for the panel switch; the exception handler adds Retry-After.
     *
     * @param  Request  $request
     */
    private function refuse($request): mixed
    {
        $request->cookies->remove('laravel_maintenance');

        if (! $this->app->maintenanceMode()->active()) {
            abort(503);
        }

        return parent::handle($request, static fn (): never => abort(503));
    }

    /**
     * @param  Request  $request
     */
    private function withStaffCookie($request, mixed $response): mixed
    {
        if ($response instanceof Response) {
            $this->bypass->refreshStaffCookie($request, $response);
        }

        return $response;
    }
}

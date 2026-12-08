<?php

declare(strict_types=1);

namespace App\Services\Maintenance;

use App\Models\User;
use App\Services\Identity\AuthGuards;
use App\Services\Routing\AdminPath;
use App\Services\Routing\CustomerPanelPaths;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The rules that let signed-in staff through maintenance mode (Q-115, user decision 27.11.2026).
 *
 * Staff receive the framework's own bypass cookie, signed with a secret derived from the application key, whenever
 * they use the panel or sign in. `ops:down` writes the same secret into the down file, so the pre-rendered
 * maintenance page honours the cookie too. The cookie only opens the door: the middleware still confirms after the
 * request that the session belongs to staff, so a copied cookie or a customer account gets the 503 page.
 */
final readonly class StaffBypass
{
    private const string COOKIE = 'laravel_maintenance';

    private const string SECRET_CONTEXT = 'maintenance-bypass';

    private const string LOGIN_CONTEXT = 'maintenance-login';

    public function __construct(private AdminPath $adminPath) {}

    /**
     * The bypass secret for the down file; stable for one application key and never shown.
     */
    public function secret(): string
    {
        return hash_hmac('sha256', self::SECRET_CONTEXT, config()->string('app.key'));
    }

    /**
     * Paths that stay reachable for everybody during maintenance: the admin panel and the sign-in page.
     *
     * @return list<string> patterns for `Request::is()`
     */
    public function openPaths(): array
    {
        $panel = app(CustomerPanelPaths::class);
        $paths = [$this->adminPath->current(), ...array_map($panel->signIn(...), $panel->locales()), ...config()->array('maintenance.open_paths'), ...$this->paymentReturnPaths()];
        $patterns = [];

        foreach ($paths as $path) {
            $path = is_string($path) ? trim($path, '/') : '';

            if ($path !== '') {
                $patterns[] = $path;
                $patterns[] = $path.'/*';
            }
        }

        return $patterns;
    }

    /**
     * The pages a customer lands on when the bank sends them back (order page, card payment page), in every locale: a
     * payment that was started before maintenance must still show its result. Both stay signed-link only.
     *
     * @return list<string> paths without the order identifier segment
     */
    private function paymentReturnPaths(): array
    {
        $default = config()->string('store_pages.default_locale');
        $pages = config()->array('store_pages.pages');
        $paths = [];

        foreach (config()->array('maintenance.payment_return_pages') as $key) {
            // The page keys contain dots, so they are read from the array instead of through a dotted config path.
            foreach ($pages[$key]['slugs'] ?? [] as $locale => $slug) {
                $paths[] = ($locale === $default ? '' : $locale.'/').$slug;
            }
        }

        return $paths;
    }

    /**
     * The Livewire update endpoint: the sign-in forms post to it, so it opens for a browser holding a login pass.
     */
    public function livewirePath(): string
    {
        return trim((string) rescue(static fn (): string => Livewire::getUpdateUri(), '', false), '/');
    }

    /**
     * The static Livewire script and its source maps (`livewire-<hash>/livewire*.js`, `*.map`): the sign-in forms cannot start
     * without them, and they carry no data, so they stay reachable for everybody during maintenance.
     *
     * @return list<string> patterns for `Request::is()`
     */
    public function livewireAssetPaths(): array
    {
        $prefix = trim(dirname($this->livewirePath()), './');

        return $prefix === '' ? [] : [$prefix.'/livewire*.js', $prefix.'/livewire*.map'];
    }

    public function isLivewireAsset(Request $request): bool
    {
        $patterns = $this->livewireAssetPaths();

        return $patterns !== [] && ($request->isMethod('GET') || $request->isMethod('HEAD')) && $request->is(...$patterns);
    }

    public function isOpenPath(Request $request): bool
    {
        return $request->is(...$this->openPaths());
    }

    public function isPanelPath(Request $request): bool
    {
        $path = trim($this->adminPath->current(), '/');

        return $request->is($path, $path.'/*');
    }

    public function isLivewireUpdate(Request $request): bool
    {
        $path = $this->livewirePath();

        return $path !== '' && $request->is($path);
    }

    /**
     * True when every component in a Livewire update request is a sign-in form: the login pass opens the endpoint for the
     * forms only, never for the public cart, checkout or contact components (the snapshot is signed, so its name can be trusted).
     */
    public function isLoginLivewireUpdate(Request $request): bool
    {
        if (! $this->isLivewireUpdate($request)) {
            return false;
        }

        $components = $request->json('components');

        if (! is_array($components) || $components === []) {
            return false;
        }

        $allowed = config()->array('maintenance.login_components');

        return array_all($components, static function (mixed $component) use ($allowed): bool {
            $snapshot = is_array($component) && is_string($component['snapshot'] ?? null) ? json_decode($component['snapshot'], true) : null;
            $name = is_array($snapshot) && is_array($snapshot['memo'] ?? null) ? ($snapshot['memo']['name'] ?? null) : null;

            return is_string($name) && in_array($name, $allowed, true);
        });
    }

    public function hasStaffCookie(Request $request): bool
    {
        $cookie = $request->cookies->get(self::COOKIE);

        return is_string($cookie) && $cookie !== '' && MaintenanceModeBypassCookie::isValid($cookie, $this->secret());
    }

    public function hasLoginPass(Request $request): bool
    {
        $cookie = $request->cookies->get(config()->string('maintenance.login_pass_cookie'));
        [$expiresAt, $mac] = array_pad(explode('.', is_string($cookie) ? $cookie : '', 2), 2, '');

        return ctype_digit($expiresAt) && (int) $expiresAt >= now()->getTimestamp() && hash_equals($this->loginMac($expiresAt), $mac);
    }

    /**
     * True when the session that just ran belongs to a user who may open the staff panel.
     */
    public function currentUserIsStaff(): bool
    {
        try {
            $user = Auth::guard(AuthGuards::STAFF)->user();
            $panel = Filament::getPanel(config()->string('maintenance.staff_panel'));

            return $user instanceof User && $panel instanceof Panel && $user->canAccessPanel($panel);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Gives staff a fresh bypass cookie when theirs is missing or about to run out.
     */
    public function refreshStaffCookie(Request $request, Response $response): void
    {
        if ($this->remainingMinutes($request) >= config()->integer('maintenance.refresh_below_minutes') || ! $this->currentUserIsStaff()) {
            return;
        }

        $cookie = MaintenanceModeBypassCookie::create($this->secret());
        $response->headers->setCookie($this->hardened($cookie->getName(), (string) $cookie->getValue(), $cookie->getExpiresTime()));
    }

    /**
     * Lets the sign-in form of an open page post to Livewire for a short while.
     */
    public function attachLoginPass(Request $request, Response $response): void
    {
        if ($this->hasLoginPass($request)) {
            return;
        }

        $expiresAt = (string) now()->addMinutes(config()->integer('maintenance.login_pass_minutes'))->getTimestamp();
        $response->headers->setCookie($this->hardened(config()->string('maintenance.login_pass_cookie'), $expiresAt.'.'.$this->loginMac($expiresAt), (int) $expiresAt));
    }

    private function remainingMinutes(Request $request): int
    {
        if (! $this->hasStaffCookie($request)) {
            return 0;
        }

        $payload = json_decode((string) base64_decode((string) $request->cookies->get(self::COOKIE), true), true);

        return is_array($payload) ? intdiv(max(0, (int) ($payload['expires_at'] ?? 0) - now()->getTimestamp()), 60) : 0;
    }

    private function loginMac(string $expiresAt): string
    {
        return hash_hmac('sha256', self::LOGIN_CONTEXT.$expiresAt, $this->secret());
    }

    private function hardened(string $name, string $value, int $expiresAt): Cookie
    {
        return Cookie::create($name, $value, $expiresAt, config()->string('session.path'), config('session.domain'), config('session.secure'), true, false, Cookie::SAMESITE_LAX);
    }
}

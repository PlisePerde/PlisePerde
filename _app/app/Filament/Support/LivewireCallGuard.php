<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse;
use Filament\Support\Components\Attributes\Exposed;
use Livewire\Component;
use Livewire\Features\SupportEvents\SupportEvents;
use ReflectionMethod;
use ReflectionNamedType;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Livewire lets a browser call every public method of a component and sends the return value back, whatever the screen shows.
 * A method written in this application is therefore callable from the browser only when it hands nothing back: an action
 * returns nothing, a download or a sign-in response. A public helper that returns data (a record, rows, a label) stays
 * usable from PHP and from the component's own view, and a browser call to it is refused before it runs. Methods of the
 * installed packages keep the packages' own rules. `#[Exposed]` opens one method on purpose.
 */
final class LivewireCallGuard
{
    private const array ANSWERS_WITHOUT_DATA = ['void', 'never', 'null', StreamedResponse::class, LoginResponse::class, RegistrationResponse::class];

    /**
     * @param  array<array-key, mixed>  $parameters
     */
    public function __invoke(Component $component, string $method, array $parameters): void
    {
        abort_unless($this->allows($component, $method), 403);

        // An event listener is run through `__dispatch`, so the method behind the event is judged too.
        if ($method !== '__dispatch') {
            return;
        }

        $event = $parameters[0] ?? null;

        if (is_string($event) && in_array($event, SupportEvents::getListenerEventNames($component), true)) {
            abort_unless($this->allows($component, SupportEvents::getListenerMethodName($component, $event)), 403);
        }
    }

    /**
     * @param  Component|class-string<Component>  $component
     */
    public function allows(Component|string $component, string $method): bool
    {
        if (! method_exists($component, $method)) {
            return true;
        }

        $reflection = new ReflectionMethod($component, $method);

        if (! str_starts_with((string) $reflection->getFileName(), app_path().DIRECTORY_SEPARATOR) || $reflection->getAttributes(Exposed::class) !== []) {
            return true;
        }

        $type = $reflection->getReturnType();

        return $type instanceof ReflectionNamedType && in_array($type->getName(), self::ANSWERS_WITHOUT_DATA, true);
    }
}

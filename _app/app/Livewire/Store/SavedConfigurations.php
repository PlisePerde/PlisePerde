<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Cart\AddConfiguredLine;
use App\Exceptions\Cart\CartVersionConflictException;
use App\Exceptions\Cart\SampleOrderException;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Rules\PlainText;
use App\Services\Cart\CartService;
use App\Services\Cart\SavedConfigurationAddress;
use App\Services\Pricing\ConfigurationValidator;
use App\Settings\CartSettings;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

/**
 * The sizes and choices a shopper kept for later (they live in this browser): the list itself is drawn in the browser, and this
 * component only takes one of them into the cart again, priced afresh by the server, with the room name it was kept with.
 */
final class SavedConfigurations extends Component
{
    private const int ROOM_NAME_LENGTH = 120;

    public string $class = '';

    /**
     * Opened to the browser on purpose (LivewireCallGuard): the answer only says whether the line is in the cart, no data.
     *
     * @return bool true once the line is in the cart, so the browser can take it off the list; nothing is lost while it is false
     */
    #[Exposed]
    public function addSaved(string $address, string $room = ''): bool
    {
        $request = app(SavedConfigurationAddress::class)->request($address);

        if ($request === null) {
            $this->dispatch('toast', message: __('saved.add_failed'), type: 'error');

            return false;
        }

        try {
            $configuration = app(ConfigurationValidator::class)->validate($request);
            $added = app(AddConfiguredLine::class)->handle($configuration);
        } catch (InvalidConfigurationException|SampleOrderException) {
            $this->dispatch('toast', message: __('saved.add_failed'), type: 'error');

            return false;
        } catch (InsufficientStockException) {
            $this->dispatch('toast', message: __('store.checkout.out_of_stock'), type: 'error');

            return false;
        }

        $room = mb_substr(trim($room), 0, self::ROOM_NAME_LENGTH);

        if ($room !== '' && app(CartSettings::class)->room_names_enabled && Validator::make(['room' => $room], ['room' => [new PlainText]])->passes()) {
            try {
                app(CartService::class)->nameRoom($added['cart'], $added['line'], $room, Auth::user(), $added['token']);
            } catch (CartVersionConflictException) {
                // The line is in the cart; only its room name was not written, and the shopper can type it again on the product page.
            }
        }

        $this->dispatch('cart-updated');
        $this->dispatch('cart-line-added', line: $added['line']->id, quantity: $configuration->quantity);
        $this->dispatch('toast', message: __('store.cart.added'), surface: 'cart');

        return true;
    }

    public function render(): View
    {
        return view('livewire.store.saved-configurations');
    }
}

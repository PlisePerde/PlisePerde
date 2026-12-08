<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Filament\Customer\Support\CustomerAccountMenu;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The signed-in visitor's menu under the header's account icon, built only when it is opened: the customer panel's own
 * navigation for a member, the way to the management panel for staff, and the guest links once the session has ended.
 */
final class AccountMenu extends Component
{
    #[Locked]
    public bool $loaded = false;

    public function load(): void
    {
        $this->loaded = true;
    }

    public function render(): View
    {
        $user = Auth::user();
        $menu = app(CustomerAccountMenu::class);
        $member = $this->loaded && $user instanceof User && $menu->isOpenTo($user);

        return view('livewire.store.account-menu', [
            'user' => $user instanceof User ? $user : null,
            'member' => $member,
            'groups' => $member ? $menu->groups() : [],
        ]);
    }
}

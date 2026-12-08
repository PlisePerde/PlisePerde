<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Filament\Customer\Support\AccountOverview;
use App\Models\User;
use App\Services\Customers\Dashboard\AccountDashboard;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Account overview at /hesabim/ (CP-02): greeting, pending actions, order tracking, recent orders, shortcuts, profile
 * completion, help and new arrivals. The page only renders what AccountDashboard collects.
 */
final class Account extends Page
{
    use HasLocalizedSlug;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    #[\Override]
    protected static ?int $navigationSort = 0;

    /** @var array<string, mixed>|null */
    private ?array $overview = null;

    public static function getNavigationLabel(): string
    {
        return __('customer.account.title');
    }

    public function getTitle(): string
    {
        return __('customer.account.title');
    }

    /**
     * The overview opens with its own greeting; it is the page's single h1.
     */
    public function getHeading(): string
    {
        return __('account_dashboard.greeting', ['name' => $this->dashboard()['name']]);
    }

    public function getSubheading(): string
    {
        $dealerCode = $this->dashboard()['dealer_code'];

        return __('account_dashboard.subtitle').($dealerCode ? ' · '.__('account_dashboard.dealer_code', ['code' => $dealerCode]) : '');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components(AccountOverview::components($this->dashboard()));
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [Action::make('backToStore')->label(__('customer.account.back_to_store'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')->url($this->dashboard()['store_url'])];
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        if ($this->overview !== null) {
            return $this->overview;
        }

        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $this->overview = app(AccountDashboard::class)->for($user);
    }

    protected static function addressKey(): string
    {
        return 'account';
    }
}

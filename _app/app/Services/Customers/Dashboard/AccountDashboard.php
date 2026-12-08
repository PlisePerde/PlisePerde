<?php

declare(strict_types=1);

namespace App\Services\Customers\Dashboard;

use App\Data\Media\ResponsiveImage;
use App\Filament\Customer\Pages\Addresses;
use App\Filament\Customer\Pages\Invoices;
use App\Filament\Customer\Pages\Orders;
use App\Filament\Customer\Pages\Returns;
use App\Filament\Customer\Pages\ServiceRequests;
use App\Filament\Customer\Pages\Windows;
use App\Models\Order;
use App\Models\User;
use App\Services\Identity\DealerCode;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Services\Store\NewArrivals;
use App\Services\Store\OpeningHoursText;
use App\Settings\ContactSettings;
use App\ValueObjects\Money;

/**
 * Everything the /hesabim/ overview shows, gathered in one place so the page stays thin (docs/06-panels/blueprints/
 * customer-account-dashboard.md §6). Sections that have nothing to show come back empty and are hidden by the view.
 */
final readonly class AccountDashboard
{
    private const int RECENT_ORDERS = 3;

    public function __construct(
        private ActiveOrderTracker $tracker,
        private PendingActions $actions,
        private ProfileCompletion $completion,
        private MoneyFormatter $money,
        private StorePages $pages,
        private ContentUrl $urls,
        private DealerCode $dealerCodes,
        private NewArrivals $arrivals,
        private ContactSettings $contact,
        private OpeningHoursText $openingHours,
        private ShopClock $clock,
    ) {}

    /**
     * @return array{
     *     name: string,
     *     dealer_code: string|null,
     *     pending_actions: list<array{key: string, tone: string, title: string, detail: string|null, url: string, label: string}>,
     *     active_order: array<string, mixed>|null,
     *     recent_orders: list<array{number: string, date: string, status: string, total: string, url: string}>,
     *     quick_links: list<array{label: string, url: string, icon: string}>,
     *     profile: array{percent: int, steps: list<array{key: string, done: bool, label: string, benefit: string, url: string}>, missing: list<array{label: string, url: string}>},
     *     help: array{whatsapp_url: string|null, phone_display: string, phone_e164: string, email: string, hours: list<string>, hour_rows: list<array{days: string, hours: string}>}|null,
     *     arrivals: list<array{productId: int, name: string, url: string, price: Money, compareAt: Money|null, size: string|null, image: ResponsiveImage|null}>,
     *     store_url: string,
     * }
     */
    public function for(User $user): array
    {
        return [
            'name' => (string) ($user->first_name ?: $user->name),
            'dealer_code' => $user->dealer_number === null ? null : $this->dealerCodes->format($user->dealer_number),
            'pending_actions' => $this->actions->for($user),
            'active_order' => $this->tracker->for($user),
            'recent_orders' => $this->recentOrders($user),
            'quick_links' => $this->quickLinks(),
            'profile' => $this->completion->for($user),
            'help' => $this->help(),
            'arrivals' => $this->arrivals->latest(app()->getLocale()),
            'store_url' => $this->urls->home(),
        ];
    }

    /**
     * @return list<array{number: string, date: string, status: string, total: string, url: string}>
     */
    private function recentOrders(User $user): array
    {
        return array_values(Order::query()->where('user_id', $user->id)->orderByDesc('id')->limit(self::RECENT_ORDERS)->get()->map(fn (Order $order): array => [
            'number' => $order->order_number,
            'date' => $order->created_at === null ? '' : $this->clock->longDate($order->created_at),
            'status' => (string) __('order_statuses.'.$order->status->value),
            'total' => $this->money->format(Money::ofMinor($order->total_minor, $order->currency_code, $order->currency_exponent), app()->getLocale()),
            'url' => $this->pages->url('order.thanks', ['publicId' => $order->public_id]),
        ])->all());
    }

    /**
     * @return list<array{label: string, url: string, icon: string}>
     */
    private function quickLinks(): array
    {
        return [
            ['label' => __('account_dashboard.quick.shop'), 'url' => $this->urls->home(), 'icon' => 'shopping-bag'],
            ['label' => __('account_dashboard.quick.measure'), 'url' => $this->pages->url('appointment.request'), 'icon' => 'calendar-days'],
            ['label' => __('account_dashboard.quick.orders'), 'url' => Orders::getUrl(), 'icon' => 'clipboard-document-list'],
            ['label' => __('account_dashboard.quick.return'), 'url' => Returns::getUrl(), 'icon' => 'arrow-uturn-left'],
            ['label' => __('account_dashboard.quick.service'), 'url' => ServiceRequests::getUrl(), 'icon' => 'wrench-screwdriver'],
            ['label' => __('account_dashboard.quick.invoices'), 'url' => Invoices::getUrl(), 'icon' => 'document-text'],
            ['label' => __('account_dashboard.quick.addresses'), 'url' => Addresses::getUrl(), 'icon' => 'map-pin'],
            ['label' => __('account_dashboard.quick.windows'), 'url' => Windows::getUrl(), 'icon' => 'squares-2x2'],
        ];
    }

    /**
     * @return array{whatsapp_url: string|null, phone_display: string, phone_e164: string, email: string, hours: list<string>, hour_rows: list<array{days: string, hours: string}>}|null
     */
    private function help(): ?array
    {
        $whatsapp = ltrim($this->contact->whatsapp_e164, '+');

        $hours = $this->openingHours->lines(app()->getLocale());

        if ($whatsapp === '' && $this->contact->phone_e164 === '' && $this->contact->email === '' && $hours === []) {
            return null;
        }

        return [
            'whatsapp_url' => $whatsapp === '' ? null : app(WhatsAppChatLink::class)->to($whatsapp),
            'phone_display' => $this->contact->phone_display,
            'phone_e164' => $this->contact->phone_e164,
            'email' => $this->contact->email,
            'hours' => $hours,
            'hour_rows' => $this->openingHours->rows(app()->getLocale()),
        ];
    }
}

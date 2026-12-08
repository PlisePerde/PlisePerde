<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Exceptions\Orders\DeliveryAddressException;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\User;
use App\Services\Orders\DeliveryAddress;
use App\Services\Orders\DeliveryAddressCorrection;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * Corrects where the parcel goes before it leaves (docs/06-panels/blueprints/admin-consumer-rights.md §3). The address the order
 * was sold with stays; the correction is its own shipping record.
 */
final class CorrectDeliveryAddressAction
{
    /** field => maximum length, as the columns hold it */
    private const array INPUTS = ['first_name' => 100, 'last_name' => 100, 'company_name' => 255, 'address_line1' => 255, 'address_line2' => 255, 'neighbourhood_name' => 150, 'district_name' => 100, 'province_name' => 100, 'postal_code' => 16, 'phone' => 16];

    private const array REQUIRED = ['address_line1', 'district_name', 'province_name'];

    private const array AREA = ['district_name', 'province_name'];

    public static function make(ViewOrder $page): Action
    {
        return Action::make('correctDeliveryAddress')
            ->label(__('consumer_rights_admin.address.action'))
            ->visible(static fn (): bool => self::mayCorrect($page))
            ->modalDescription(__('consumer_rights_admin.address.help'))
            ->fillForm(static fn (): array => (array) app(DeliveryAddress::class)->of($page->orderModel()->id))
            ->schema(static fn (): array => self::fields($page->orderModel()->id))
            ->action(static function (array $data) use ($page): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayCorrect($page), 403);

                try {
                    app(DeliveryAddressCorrection::class)->correct($page->orderModel(), $data, (string) ($data['reason'] ?? ''), $actor);
                } catch (DeliveryAddressException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                $page->forgetOrder();
                Notification::make()->title(__('consumer_rights_admin.address.saved'))->success()->send();
            });
    }

    /**
     * @return list<TextInput|Textarea>
     */
    private static function fields(int $orderId): array
    {
        $keepsArea = app(DeliveryAddressCorrection::class)->keepsArea($orderId);
        $fields = [];

        foreach (self::INPUTS as $name => $length) {
            $fields[] = TextInput::make($name)->label(__('consumer_rights_admin.address.fields.'.$name))->maxLength($length)
                ->required(in_array($name, self::REQUIRED, true))->disabled($keepsArea && in_array($name, self::AREA, true));
        }

        $fields[] = Textarea::make('directions')->label(__('consumer_rights_admin.address.fields.directions'))->maxLength(500);
        $fields[] = Textarea::make('reason')->label(__('consumer_rights_admin.address.reason'))->required()->maxLength(500);

        return $fields;
    }

    private static function mayCorrect(ViewOrder $page): bool
    {
        $user = Auth::user();

        // The form shows the whole address, so it also needs the right to read personal data.
        return $user instanceof User && $user->can('change_order_status') && $user->can('view_personal_data') && $user->can('view', $page->orderModel()) && app(DeliveryAddressCorrection::class)->isOpen($page->orderModel());
    }
}

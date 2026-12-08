<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceRequests;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Orders\DeliveryAddress;
use App\Services\Service\ServicePhotoShelf;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;

/**
 * Reaching the customer and looking at what they sent, without downloading it
 * (docs/06-panels/blueprints/admin-service-request.md, AC-07).
 */
final class ServiceRequestDetails
{
    /**
     * @return list<TextEntry>
     */
    public static function contact(): array
    {
        $personal = static fn (): bool => (bool) Auth::user()?->can('view_personal_data');

        return [
            TextEntry::make('contact_name')->label(__('panel_columns.order_contact_name'))->visible($personal)->placeholder('—'),
            TextEntry::make('contact_phone')->label(__('panel_columns.order_contact_phone'))->visible($personal)->placeholder('—')->copyable()
                ->url(static fn (ServiceRequest $record): ?string => blank($record->contact_phone) ? null : 'tel:'.preg_replace('/[^0-9+]/', '', (string) $record->contact_phone)),
            TextEntry::make('contact_email')->label(__('panel_columns.order_contact_email'))->visible($personal)->placeholder('—')->copyable()
                ->url(static fn (ServiceRequest $record): ?string => blank($record->contact_email) ? null : 'mailto:'.$record->contact_email),
            TextEntry::make('delivery_address')->label(__('panel_columns.order_shipping_address'))->visible($personal)->placeholder('—')->columnSpanFull()
                ->state(static function (ServiceRequest $record): ?string {
                    $address = app(DeliveryAddress::class)->of($record->order_id);

                    return $address === null ? null : implode(', ', array_filter([$address->neighbourhood_name, $address->address_line1, $address->address_line2, $address->district_name.' / '.$address->province_name, $address->directions]));
                }),
        ];
    }

    public static function orderUrl(?int $orderId): ?string
    {
        $order = $orderId === null ? null : Order::query()->find($orderId);

        return $order !== null && OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : null;
    }

    public static function files(): Section
    {
        $addresses = static function (ServiceRequest $record): array {
            $actor = Auth::user();

            return app(ServicePhotoShelf::class)->addresses($actor instanceof User ? $actor : null, $record);
        };

        return Section::make(__('admin.service.files'))->visible(static fn (ServiceRequest $record): bool => $addresses($record) !== [])->schema([
            RepeatableEntry::make('file_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(50)
                ->state(static fn (ServiceRequest $record): array => array_map(static fn (array $file): array => ['photo' => $file['image'] ? $file['url'] : null, 'video' => $file['image'] ? null : $file['url']], $addresses($record)))
                ->schema([
                    ImageEntry::make('photo')->hiddenLabel()->imageHeight(160)->checkFileExistence(false)->visible(static fn (?string $state): bool => $state !== null)
                        ->url(static fn (?string $state): ?string => $state)->openUrlInNewTab(),
                    TextEntry::make('video')->hiddenLabel()->visible(static fn (?string $state): bool => $state !== null)
                        ->formatStateUsing(static fn (): string => (string) __('order_ops.service.open_video'))->url(static fn (?string $state): ?string => $state)->openUrlInNewTab(),
                ]),
        ]);
    }
}

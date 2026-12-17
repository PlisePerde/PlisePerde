<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\PrivacyRequests\PrivacyRequestResource;
use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MessageLog;
use App\Models\Order;
use App\Models\PrivacyRequest;
use App\Models\ProductQuestion;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\StoreReview;
use App\Services\Staff\CustomerTimeline;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * The single timeline of the customer page (V-02). Each kind follows the permission of its own module; staff notes need
 * `view_personal_data`. A row links to its record when the viewer may open it.
 */
final class CustomerTimelineSection
{
    /** @var array<string, class-string<Model>> */
    private const array MODELS = [
        'order' => Order::class, 'appointment' => Appointment::class, 'message' => MessageLog::class, 'return' => ReturnRequest::class,
        'service' => ServiceRequest::class, 'invoice' => Invoice::class, 'privacy' => PrivacyRequest::class, 'review' => Review::class,
        'store_review' => StoreReview::class, 'question' => ProductQuestion::class,
    ];

    /** @var array<string, class-string<resource>> kinds whose records have a page of their own */
    private const array PAGES = [
        'order' => OrderResource::class, 'appointment' => AppointmentResource::class, 'return' => ReturnRequestResource::class,
        'service' => ServiceRequestResource::class, 'invoice' => InvoiceResource::class, 'privacy' => PrivacyRequestResource::class,
    ];

    public static function make(): Section
    {
        return Section::make(__('content_followups.timeline.title'))
            ->visible(static fn (): bool => self::kinds() !== [])
            ->collapsible()
            ->schema([
                RepeatableEntry::make('timeline_rows')->hiddenLabel()->contained(false)->gridContainer()->columns(['default' => 2, '@2xl' => 4, '!@lg' => 4])->maxItemsForProcessing(500)->placeholder('—')
                    ->state(static fn (Customer $record): array => self::rows($record))
                    ->schema([
                        TextEntry::make('at')->label(__('customer_rows.date')),
                        TextEntry::make('kind_label')->label(__('order_ops.timeline.kind'))->badge()->color('gray'),
                        TextEntry::make('text')->label(__('order_ops.timeline.event'))->columnSpan(['default' => 2, '@2xl' => 1, '!@lg' => 1])->url(static function (TextEntry $component): ?string {
                            $row = $component->getContainer()->getConstantState();

                            return is_array($row) && is_string($row['url'] ?? null) ? $row['url'] : null;
                        }),
                        TextEntry::make('actor')->label(__('order_ops.timeline.actor')),
                    ]),
            ]);
    }

    /**
     * @return list<string> the kinds this viewer may see
     */
    public static function kinds(): array
    {
        $user = Auth::user();

        if ($user === null) {
            return [];
        }

        return array_values(array_filter(CustomerTimeline::KINDS, static fn (string $kind): bool => $kind === 'note' ? (bool) $user->can('view_personal_data') : (bool) $user->can('viewAny', self::MODELS[$kind])));
    }

    /**
     * @return list<array<string, string|null>>
     */
    private static function rows(Customer $customer): array
    {
        $rows = app(CustomerTimeline::class)->of($customer, self::kinds(), config()->integer('panel_limits.customer.timeline_rows'));
        $urls = self::urls($rows);

        return array_map(static fn (array $row): array => [
            'at' => $row['at'], 'kind_label' => (string) __('content_followups.timeline.kinds.'.$row['kind']), 'text' => $row['text'], 'actor' => $row['actor'],
            'url' => $urls[$row['kind'].':'.$row['id']] ?? null,
        ], $rows);
    }

    /**
     * One read per kind for the records that have a page.
     *
     * @param  list<array{kind: string, id: int}>  $rows
     * @return array<string, string>
     */
    private static function urls(array $rows): array
    {
        $ids = [];

        foreach ($rows as $row) {
            if (array_key_exists($row['kind'], self::PAGES)) {
                $ids[$row['kind']][] = $row['id'];
            }
        }

        $urls = [];

        foreach ($ids as $kind => $keys) {
            $resource = self::PAGES[$kind];

            foreach (self::MODELS[$kind]::query()->whereKey($keys)->get() as $record) {
                if ($resource::canView($record)) {
                    $urls[$kind.':'.$record->getKey()] = $resource::getUrl('view', ['record' => $record]);
                }
            }
        }

        return $urls;
    }
}

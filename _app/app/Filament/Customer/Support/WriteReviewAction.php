<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support;

use App\Exceptions\Reviews\ReviewException;
use App\Models\Order;
use App\Models\User;
use App\Services\Reviews\CustomerPhotos;
use App\Services\Reviews\CustomerReviewData;
use App\Services\Reviews\ReviewPhotos;
use App\Services\Reviews\ReviewService;
use App\Services\Security\UploadImageTypes;
use App\Settings\ReviewSettings;
use App\Settings\SecuritySettings;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * The member's "write a review" action (docs/06-panels/blueprints/customer-reviews.md), shared by the page header and the
 * list of lines waiting for a review. The line's order is checked against the member again inside the action.
 */
final class WriteReviewAction
{
    /** Browser-side Livewire event every review list of the page listens to, so a sent review shows without a reload. */
    public const string CHANGED_EVENT = 'customer-reviews-changed';

    /**
     * @return array<int, string> the member's reviewable lines, "order number · product"
     */
    public static function lineOptions(): array
    {
        return array_map(static fn (array $line): string => $line['order_number'].' · '.$line['product'], app(CustomerReviewData::class)->pendingLines((int) Auth::id()));
    }

    public static function make(string $name = 'writeReview'): Action
    {
        return Action::make($name)
            ->label(__('customer.reviews.write'))
            ->schema([
                Select::make('order_item_id')->label(__('customer.reviews.line'))->required()->options(static fn (): array => self::lineOptions()),
                Select::make('rating')->label(__('customer.reviews.rating'))->required()->options(self::stars()),
                TextInput::make('title')->label(__('customer.reviews.review_title'))->maxLength(static fn (): int => app(ReviewService::class)->titleMaxChars()),
                Textarea::make('body')->label(__('customer.reviews.body'))->helperText(__('product_reviews.form.optional'))->maxLength(static fn (): int => app(ReviewService::class)->bodyMaxChars()),
                Toggle::make('anonymous')->label(__('customer.reviews.anonymous')),
                FileUpload::make('photos')->label(__('customer.reviews.photos'))->multiple()->acceptedFileTypes(static fn (): array => app(UploadImageTypes::class)->mimes())->disk('local')->directory('reviews/tmp')->visibility('private')->maxFiles(static fn (): int => app(ReviewSettings::class)->max_photos)->maxSize(static fn (): int => app(SecuritySettings::class)->uploadFieldLimitKilobytes()),
                Toggle::make('gallery_consent')->label(__('gallery.consent'))->default(false),
            ])
            ->action(static function (array $data, Action $action, Component $livewire): void {
                self::submit($data, $action, $livewire);
            });
    }

    /**
     * @return array<int, string>
     */
    public static function stars(): array
    {
        return [5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function submit(array $data, Action $action, Component $livewire): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);
        $item = DB::table('order_items')->where('id', (int) $data['order_item_id'])->first();
        $order = $item === null ? null : Order::query()->where('id', $item->order_id)->where('user_id', $actor->id)->first();
        abort_unless($order instanceof Order, 404);

        try {
            $publicId = app(ReviewService::class)->submit($order, (int) $data['order_item_id'], (int) $data['rating'], isset($data['title']) ? (string) $data['title'] : null, isset($data['body']) ? (string) $data['body'] : null, (bool) ($data['anonymous'] ?? false), $actor->id, app()->getLocale());
            $photos = array_map(strval(...), array_values((array) ($data['photos'] ?? [])));
            app(ReviewPhotos::class)->attach($publicId, $photos);

            if (($data['gallery_consent'] ?? false) && $photos !== []) {
                app(CustomerPhotos::class)->allow($publicId);
            }
        } catch (ReviewException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();
            $action->halt();

            return;
        }

        if (method_exists($livewire, 'flushCachedTableRecords')) {
            $livewire->flushCachedTableRecords();
        }

        $livewire->dispatch(self::CHANGED_EVENT);
        Notification::make()->title(__('customer.reviews.created'))->success()->send();
    }
}

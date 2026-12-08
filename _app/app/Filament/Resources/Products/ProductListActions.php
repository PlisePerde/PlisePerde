<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products;

use App\Actions\Catalog\ChangeProductStatus;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\Catalog\ProductDuplicator;
use App\Services\Localization\Locales;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Copying a product as a draft and changing the status of several products, each judged by the publication conditions
 * (docs/06-panels/blueprints/admin-catalog.md, AI-04).
 */
final class ProductListActions
{
    public static function duplicate(): Action
    {
        $may = static fn (): bool => (bool) Auth::user()?->can('create', Product::class);

        return Action::make('duplicate')->label(__('order_ops.catalog.duplicate'))->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
            ->visible($may)
            ->schema(static fn (Product $record): array => [
                TextInput::make('sku_suffix')->label(__('order_ops.catalog.sku_suffix'))->helperText(__('order_ops.catalog.sku_suffix_help'))->required()->maxLength(16)->regex('/^[A-Za-z0-9]+$/')
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $taken = app(ProductDuplicator::class)->takenCodes($record, (string) $value);

                        if ($taken !== []) {
                            $fail((string) __('order_ops.catalog.sku_taken', ['codes' => implode(', ', array_slice($taken, 0, 3))]));
                        }
                    }),
            ])
            ->action(static function (Product $record, array $data) use ($may): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $may(), 403);
                $copy = app(ProductDuplicator::class)->duplicate($record, (string) $data['sku_suffix'], $actor);
                Notification::make()->success()->title(__('order_ops.catalog.duplicated'))
                    ->actions([Action::make('open')->label(__('order_ops.catalog.open_copy'))->url(ProductResource::getUrl('edit', ['record' => $copy]))])->send();
            });
    }

    /**
     * @return list<BulkAction>
     */
    public static function statusChanges(): array
    {
        return [self::bulk('publishSelected', 'publish_selected', PublicationStatus::Published), self::bulk('draftSelected', 'draft_selected', PublicationStatus::Draft)];
    }

    private static function bulk(string $name, string $label, PublicationStatus $target): BulkAction
    {
        return BulkAction::make($name)->label(__('order_ops.catalog.'.$label))->requiresConfirmation()->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => (bool) Auth::user()?->can('Update:Product'))
            ->action(static function (Collection $records) use ($target): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('Update:Product'), 403);
                $done = 0;
                $refused = [];

                foreach ($records as $record) {
                    if (! $record instanceof Product || ! $actor->can('update', $record)) {
                        continue;
                    }

                    $reasons = app(ChangeProductStatus::class)->handle($record, $target, $actor);

                    if ($reasons === []) {
                        $done++;
                    } elseif ($reasons !== null) {
                        $refused[] = ($record->translated('name', app(Locales::class)->default()->code) ?? '#'.$record->id).': '.implode(' ', $reasons);
                    }
                }

                $notification = Notification::make()->title(__('order_ops.catalog.bulk_result', ['done' => $done, 'refused' => count($refused)]));

                if ($refused !== []) {
                    $notification->body(e(implode(' | ', array_slice($refused, 0, 10))))->persistent();
                }

                ($refused === [] ? $notification->success() : $notification->warning())->send();
            });
    }
}

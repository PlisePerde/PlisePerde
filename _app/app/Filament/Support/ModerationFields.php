<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Reviews\ReviewService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;

/**
 * The reason fields of the review and question moderation queues (YRM-16, YRM-20, YRM-41).
 */
final class ModerationFields
{
    public static function rejectReason(): Select
    {
        return Select::make('reason')->label(__('admin_moderation.reject_reason'))->required()
            ->options(collect(ReviewService::REJECT_REASONS)->mapWithKeys(static fn (string $reason): array => [$reason => (string) __('admin.reviews.reasons.'.$reason)])->all());
    }

    /**
     * Hiding a published text takes one of the same fixed reasons as rejecting it, plus the moderator's explanation (AB-02).
     *
     * @return array{Select, Textarea}
     */
    public static function hideWithCode(): array
    {
        return [
            self::rejectReason()->name('reason_code')->statePath('reason_code')->label(__('admin_moderation.hide_reason')),
            Textarea::make('note')->label(__('order_ops.moderation.hide_note'))->required()->maxLength(config()->integer('reviews.hide_reason_max_chars') - 40),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function hideText(array $data): string
    {
        return '['.__('admin.reviews.reasons.'.$data['reason_code']).'] '.$data['note'];
    }

    public static function hideReason(): Textarea
    {
        return Textarea::make('reason')->label(__('admin_moderation.hide_reason'))->required()->maxLength(config()->integer('reviews.hide_reason_max_chars'));
    }
}

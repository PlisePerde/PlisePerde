<?php

declare(strict_types=1);

namespace App\Filament\Resources\Segments;

use App\Models\Segment;
use App\Services\Segments\SegmentComputer;
use App\Services\Segments\SegmentUsage;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The estimate before saving (BJ-02) and the warning before a used segment is switched off (BJ-03).
 */
final class SegmentGuardFields
{
    /**
     * @param  Closure(array<string, mixed>): array<string, mixed>  $normalize  turns a typed rule into its stored shape
     * @return list<Component|Field>
     */
    public static function make(Closure $normalize): array
    {
        $emptiesAudience = static fn (Get $get, ?Segment $record): bool => $record instanceof Segment && $record->is_active && ! $get('is_active') && app(SegmentUsage::class)->promotions($record->id) !== [];

        return [
            Actions::make([
                Action::make('estimate')->label(__('order_ops.segment.estimate'))->color('gray')
                    ->visible(static fn (): bool => SegmentResource::canViewAny())
                    ->action(static function (Get $get) use ($normalize): void {
                        abort_unless(SegmentResource::canViewAny(), 403);
                        $rules = array_values(array_filter((array) $get('rules'), static fn (mixed $rule): bool => is_array($rule) && filled($rule['metric'] ?? null) && (filled($rule['value_integer'] ?? null) || filled($rule['group_value'] ?? null))));
                        $rules = array_map(static function (array $rule) use ($normalize): array {
                            // The form holds what was typed; the stored shape is the same one a save would write.
                            $rule['value_integer'] = SegmentResource::storedValue((string) $rule['metric'], $rule['value_integer'] ?? null);

                            return $normalize($rule + ['group_value' => null]);
                        }, $rules);

                        Notification::make()->info()->title(__('order_ops.segment.estimated', ['count' => app(SegmentComputer::class)->estimate((string) $get('match_mode'), $rules)]))->send();
                    }),
            ])->columnSpanFull(),
            Callout::make(__('order_ops.segment.empties'))->warning()->columnSpanFull()->visible($emptiesAudience)
                ->description(static fn (?Segment $record): ?string => $record instanceof Segment ? (string) __('order_ops.segment.empties_body', ['count' => count(app(SegmentUsage::class)->promotions($record->id)), 'titles' => implode(', ', app(SegmentUsage::class)->promotions($record->id))]) : null),
            Checkbox::make('confirm_empty')->label(__('order_ops.segment.empties_confirm'))->accepted()->dehydrated(false)->columnSpanFull()->visible($emptiesAudience),
        ];
    }
}

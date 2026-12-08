<?php

declare(strict_types=1);

namespace App\Filament\Resources\Segments\Pages;

use App\Filament\Resources\Segments\SegmentResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

final class CreateSegment extends CreateRecord
{
    #[\Override]
    protected static string $resource = SegmentResource::class;

    use QueuesComputation;

    /** Common starting points: the rules are filled in and can be changed before saving (BJ-04). */
    private const array EXAMPLES = [
        'first_order' => [['metric' => 'first_order', 'operator' => 'eq', 'value_integer' => '1']],
        'loyal' => [['metric' => 'order_count', 'operator' => 'gte', 'value_integer' => '3']],
        'sleeping' => [['metric' => 'order_count', 'operator' => 'gte', 'value_integer' => '1'], ['metric' => 'last_order_days_ago', 'operator' => 'gte', 'value_integer' => '180']],
    ];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('fromExample')->label(__('order_ops.segment.from_example'))->color('gray')
                ->schema([Select::make('example')->label(__('order_ops.segment.example'))->required()->options(array_combine(array_keys(self::EXAMPLES), array_map(static fn (string $key): string => (string) __('order_ops.segment.examples.'.$key), array_keys(self::EXAMPLES))))])
                ->action(function (array $data): void {
                    abort_unless(SegmentResource::canCreate(), 403);
                    $key = (string) $data['example'];

                    if (isset(self::EXAMPLES[$key])) {
                        $this->data['name'] = (string) __('order_ops.segment.examples.'.$key);
                        $this->data['match_mode'] = 'all';
                        $this->data['rules'] = collect(self::EXAMPLES[$key])->mapWithKeys(static fn (array $rule): array => [(string) Str::uuid() => $rule + ['window_days' => null, 'group_value' => null]])->all();
                    }
                }),
        ];
    }

    protected function afterCreate(): void
    {
        $this->queueComputation();
    }
}

@php
    $blocks = $this->blocks();
    $waiting = $this->waiting();
    $waitingTotal = $this->waitingTotal();
    $days = $this->days();
    $today = $this->today();
    $dropHours = $this->hours();
    $rows = $this->visibleHours($blocks);
    $notes = $this->dayNotes($rows);
    $columns = $this->columns();
    $line = 'border border-gray-200 dark:border-white/10';
    $todayTint = 'bg-primary-50/60 dark:bg-primary-400/10';
    $tones = [
        'primary' => 'border-s-primary-600 bg-primary-50 dark:border-s-primary-400 dark:bg-primary-950',
        'warning' => 'border-s-warning-600 bg-warning-50 dark:border-s-warning-400 dark:bg-warning-950',
        'success' => 'border-s-success-600 bg-success-50 dark:border-s-success-400 dark:bg-success-950',
    ];
@endphp

<div class="grid grid-cols-1 items-start gap-6 2xl:grid-cols-[minmax(0,1fr)_18rem]" x-data="{ over: null, preferred: null, dragging: false, begin() { setTimeout(this.lift.bind(this), 0) }, lift() { this.dragging = true } }" x-on:dragend.window="dragging = false" x-on:drop.window="dragging = false" x-init="if (window.innerWidth < 640 && ! new URLSearchParams(window.location.search).has('view')) { $wire.set('view_mode', 'day') }" wire:poll.60s.visible>
    <x-filament::section class="min-w-0">
        <div class="mb-3 flex flex-wrap gap-2">
            @foreach ($this::STATUS_COLORS as $status => $color)
                <x-filament::badge :color="$color">{{ __('admin.appointments.statuses.'.$status) }}</x-filament::badge>
            @endforeach
        </div>

        @if ($blocks === [])
            <p class="mb-3 text-sm text-gray-500 dark:text-gray-400" role="status">{{ __('queue_hints.calendar_empty_week') }}</p>
        @endif

        <div class="relative overflow-x-auto">
            <table class="w-full min-w-[48rem] table-fixed border-collapse text-xs text-gray-950 dark:text-white">
                <caption class="sr-only">{{ __('queue_hints.calendar_caption') }}</caption>
                <thead>
                    <tr>
                        <th class="{{ $line }} w-16 p-1"></th>
                        @foreach ($columns as $column)
                            @php($day = $column['day'])
                            <th scope="col" x-bind:class="preferred === @js($day) ? 'bg-warning-50 dark:bg-warning-950' : ''" class="{{ $line }} {{ $day === $today ? 'bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-400' : '' }} p-2 font-semibold" @if ($day === $today) aria-current="date" @endif>
                                @if ($column['team'] !== null)
                                    <span class="block">{{ $column['team'] }}</span>
                                @else
                                    <span class="block">{{ __('store.showroom.days.'.['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'][\Carbon\CarbonImmutable::parse($day)->dayOfWeekIso - 1]) }}</span>
                                @endif
                                <span class="block tabular-nums font-normal">{{ $this->dayLabel($day) }}</span>
                                @if ($notes[$day]['closed'])
                                    <x-filament::badge color="gray">{{ __('queue_hints.closed') }}</x-filament::badge>
                                @elseif ($notes[$day]['load'] !== null)
                                    <x-filament::badge :color="$notes[$day]['load']['booked'] >= $notes[$day]['load']['capacity'] ? 'danger' : 'gray'">{{ $notes[$day]['load']['booked'] }}/{{ $notes[$day]['load']['capacity'] }}</x-filament::badge>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $hour)
                        <tr>
                            <th scope="row" class="{{ $line }} p-1 align-top tabular-nums font-normal text-gray-500 dark:text-gray-400">{{ sprintf('%02d:00', $hour) }}</th>
                            @foreach ($columns as $column)
                                @php($day = $column['day'])
                                @php($cell = $day.'|'.$hour.'|'.($column['team_id'] ?? 0))
                                <td class="{{ $line }} relative {{ isset($notes[$day]['outside'][$hour]) ? 'bg-gray-100 dark:bg-white/5' : ($day === $today ? $todayTint : '') }} h-16 p-1 align-top"
                                    @if (in_array($hour, $dropHours, true))
                                        x-bind:class="[over === @js($cell) ? 'ring-2 ring-inset ring-primary-600 dark:ring-primary-400' : '', preferred === @js($day) ? 'bg-warning-50 dark:bg-warning-950' : '']"
                                        x-on:dragover.prevent="over = @js($cell)" x-on:dragleave="over = null"
                                        x-on:drop.prevent="over = null; preferred = null; $wire.move(parseInt($event.dataTransfer.getData('text/plain')), @js($day), @js((int) $hour)@if ($column['team_id'] !== null), @js((int) $column['team_id'])@endif)"
                                    @endif>
                                    @if (isset($notes[$day]['outside'][$hour]))
                                        <span class="sr-only">{{ __($notes[$day]['closed'] ? 'queue_hints.closed' : 'queue_hints.outside_hours') }}</span>
                                    @endif
                                    @if (in_array($hour, $dropHours, true) && ! isset($notes[$day]['outside'][$hour]) && \App\Filament\Resources\Appointments\CreateAppointmentAction::allowed())
                                        <x-filament::icon-button icon="heroicon-o-plus" size="xs" color="gray" :label="__('order_ops.new_appointment.at', ['day' => $this->dayLabel($day), 'hour' => sprintf('%02d:00', $hour)])" wire:click="mountAction('createAppointment', { date: '{{ $day }}', hour: {{ (int) $hour }} })" class="float-right" />
                                    @endif
                                    @foreach ($this->cellBlocks($blocks, $column, (int) $hour, $loop->first) as $block)
                                        @if ($block['continued'])
                                            <span class="sr-only">{{ __('queue_hints.continues') }}: {{ $block['title'] }}</span>
                                            @continue
                                        @endif
                                        {{-- The block is as tall as the visit lasts: one row is one hour, so minutes become a share of the row. --}}
                                        <div x-bind:class="dragging ? 'pointer-events-none' : ''" data-calendar-block class="absolute z-10"
                                             x-bind:style="{ top: 'calc({{ $block['offset'] }} / 60 * (100% + 1px))', height: 'calc({{ $block['minutes'] }} / 60 * (100% + 1px) - 1px)', left: 'calc({{ $block['lane'] }} / {{ $block['lanes'] }} * 100% + 0.25rem)', width: 'calc(100% / {{ $block['lanes'] }} - 0.5rem)' }">
                                            <a href="{{ $block['url'] }}"
                                               @if ($block['movable']) draggable="true" x-on:dragstart="$event.dataTransfer.setData('text/plain', @js((string) $block['id'])); begin()" @else draggable="false" @endif
                                               class="{{ $tones[$this::STATUS_COLORS[$block['status']]] }} {{ $block['movable'] ? 'cursor-move' : '' }} block h-full overflow-hidden break-words border-s-4 px-1.5 py-1 leading-snug"
                                               title="{{ __('admin.appointments.statuses.'.$block['status']) }}">
                                                <span class="block font-semibold">{{ $block['title'] }}</span>
                                                <span class="block">{{ __('admin.appointments.statuses.'.$block['status']) }}</span>
                                                @if ($block['conflict'])
                                                    <x-filament::badge color="danger">{{ __('queue_hints.conflict') }}</x-filament::badge>
                                                @endif
                                                @if ($block['detail'] !== '')
                                                    <span class="block">{{ $block['detail'] }}</span>
                                                @endif
                                                @if ($block['team'])
                                                    <span class="block text-gray-600 dark:text-gray-300">{{ $block['team'] }}</span>
                                                @endif
                                            </a>
                                            @if ($block['movable'])
                                                <x-filament::icon-button icon="heroicon-o-arrows-pointing-out" size="sm" color="gray" :label="__('queue_hints.move_visit').': '.$block['title']" wire:click="mountAction('moveVisit', { appointment: {{ (int) $block['id'] }} })" class="absolute end-0 top-0 z-20" />
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <aside class="order-first lg:order-last">
        <x-filament::section :heading="__('admin.calendar_view.waiting')">
            <x-slot name="afterHeader">
                <x-filament::badge color="gray">{{ $waitingTotal }}</x-filament::badge>
            </x-slot>

            @if ($waiting === [])
                <x-filament::empty-state :heading="__('admin.calendar_view.none_waiting')" icon="heroicon-o-inbox" :contained="false" />
            @else
                <ul class="flex flex-col gap-2 text-sm">
                    @foreach ($waiting as $item)
                        <li @if ($item['movable']) draggable="true" x-on:dragstart="$event.dataTransfer.setData('text/plain', @js((string) $item['id'])); preferred = @js($item['preferred_day'])" x-on:dragend="preferred = null" @endif
                            class="{{ $line }} {{ $item['movable'] ? 'cursor-move' : '' }}">
                            <a href="{{ $item['url'] }}" draggable="false" class="block break-words px-3 py-2 hover:bg-gray-50 dark:hover:bg-white/5">
                                <span class="block font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</span>
                                @if ($item['overdue'])
                                    <x-filament::badge color="danger">{{ __('queue_hints.overdue') }}</x-filament::badge>
                                @endif
                                @if ($item['detail'] !== '')
                                    <span class="block text-gray-500 dark:text-gray-400">{{ $item['detail'] }}</span>
                                @endif
                            </a>
                            @if ($item['movable'])
                                <x-filament::icon-button icon="heroicon-o-arrows-pointing-out" size="sm" color="gray" :label="__('queue_hints.move_visit').': '.$item['title']" wire:click="mountAction('moveVisit', { appointment: {{ (int) $item['id'] }} })" class="m-1" />
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($waitingTotal > count($waiting))
                    <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('appointment_calendar.waiting_shown', ['shown' => count($waiting), 'total' => $waitingTotal]) }}
                        <x-filament::link :href="$this->appointmentListUrl()">{{ __('appointment_calendar.all_appointments') }}</x-filament::link>
                    </p>
                @endif
            @endif
        </x-filament::section>
    </aside>
</div>

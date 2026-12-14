@php($lineRows = $this->lineRows())
@if ($lineRows !== [])
    {{-- The sizes already finished: one short row each, with a pencil to change it and a cross to drop it. --}}
    <ul class="flex min-w-0 flex-col gap-title-desc-tight" data-wizard-lines>
        @foreach ($lineRows as $position => $row)
            <li class="flex min-w-0 items-center justify-between gap-action border border-border px-2 py-title-desc-tight" wire:key="measure-{{ $position }}" data-wizard-line>
                <span class="flex min-w-0 flex-col">
                    <span class="type-label break-words text-text-strong">{{ $row['size'] }}@if ($row['quantity'] > 1) × {{ $row['quantity'] }}@endif</span>
                    <span class="type-caption break-words">{{ trim($row['choices'].($row['room'] === '' ? '' : ' · '.$row['room']), ' ·') }}</span>
                </span>
                <span class="flex shrink-0 items-center gap-1">
                    @if ($row['total'] !== null)
                        <span class="type-data tabular-nums border border-border px-2 py-1 transition-colors hover:border-action-primary-hover hover:bg-action-primary-hover hover:text-action-primary-fg">{{ $row['total'] }}</span>
                    @endif
                    <x-store.icon-button icon="pencil" label="{{ __('wizard.edit_measure') }}: {{ $row['size'] }}" wire:click="editMeasure({{ $position }})" data-edit-measure />
                    <x-store.icon-button icon="x-mark" label="{{ __('wizard.remove_measure') }}: {{ $row['size'] }}" wire:click="removeMeasure({{ $position }})" data-remove-measure />
                </span>
            </li>
        @endforeach
    </ul>
    @if (($showTotal ?? false) && ($allTotal = $this->allMeasuresTotal()) !== null)
        @php($vatDisplay = app(\App\Services\Pricing\PriceDisplay::class))
        <p class="type-price flex flex-wrap justify-between gap-x-stack border border-border bg-selected-bg p-action" data-all-measures-total><span>{{ __('wizard.all_measures_total') }}</span><span class="tabular-nums">{{ trim($allTotal.' '.$vatDisplay->label($vatDisplay->zone(), $this->product)) }}</span></p>
    @endif
@endif

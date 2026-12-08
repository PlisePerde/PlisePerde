@php
    $id = 'm-'.$component.'-'.$state;
    $forced = in_array($state, ['hover', 'active', 'focus', 'success'], true) ? $state : null;
    $disabled = $state === 'disabled';
    $error = $state === 'error';
    $selected = $state === 'selected';
    $loading = $state === 'loading';
    $readonly = $state === 'readonly';
    $mixed = $state === 'indeterminate';
    $options = ['a' => 'Venetian', 'b' => 'Pleated'];
    $sgCellTabs = [$id.'-details' => 'Details', $id.'-care' => 'Care'];
    $sgCellItems = [['id' => 'time', 'title' => 'How long does it take', 'body' => 'Five to seven working days.', 'open' => $selected]];
    $sgCellState = match ($state) { 'loading' => 'applying', 'error' => 'invalid', 'success' => 'applied', default => 'idle' };
    $sgCellItems2 = [['id' => $id.'-root', 'label' => 'Blinds', 'open' => true, 'children' => [['id' => $id.'-leaf', 'label' => 'Pleated']]]];
@endphp
<div class="flex min-w-0 flex-col gap-1" @if ($forced !== null) data-force="{{ $forced }}" @endif data-matrix-cell="{{ $component }}:{{ $state }}">
    @switch($component)
        @case('button')
            <x-store.button class="matrix-solid matrix-focus" :aria-disabled="$disabled ? 'true' : null" :aria-busy="$loading ? 'true' : null">
                @if ($loading)
                    <x-store.spinner />
                @endif
                <span>Add to cart</span>
            </x-store.button>
            @break
        @case('input')
            <x-store.input :name="$id" value="120" :disabled="$disabled" :readonly="$readonly" :error="$error ? 'Enter a width' : null" :aria-busy="$loading ? 'true' : null" aria-label="Width" />
            @if ($error)
                <p id="{{ $id }}-error" class="text-xs text-danger">Enter a width</p>
            @elseif ($state === 'success')
                <p class="flex items-center gap-1 text-xs text-success"><x-store.icon name="check-circle" size="size-4" />Width accepted</p>
            @elseif ($loading)
                <x-store.inline-loading />
            @endif
            @break
        @case('select')
            <x-store.select :name="$id" :options="$options" selected="a" :readonly="$readonly" :disabled="$disabled" :error="$error ? 'Pick a type' : null" aria-label="Type" />
            @if ($error)
                <p id="{{ $id }}-error" class="text-xs text-danger">Pick a type</p>
            @elseif ($state === 'success')
                <p class="flex items-center gap-1 text-xs text-success"><x-store.icon name="check-circle" size="size-4" />Type saved</p>
            @elseif ($loading)
                <x-store.inline-loading />
            @endif
            @break
        @case('checkbox')
            <x-store.checkbox :name="$id" label="Blackout" value="1" class="matrix-focus {{ $error ? 'border-danger' : '' }}" :checked="$selected" :indeterminate="$mixed" :disabled="$disabled" :aria-invalid="$error ? 'true' : null" />
            @break
        @case('radio')
            <x-store.radio :name="$id" label="Blackout" value="1" class="matrix-focus {{ $error ? 'border-danger' : '' }}" :checked="$selected" :disabled="$disabled" :aria-invalid="$error ? 'true' : null" />
            @break
        @case('switch')
            <x-store.switch :name="$id" label="Notify" :checked="$selected" :disabled="$disabled" :error="$error ? 'Required' : null" />
            @break
        @case('slider')
            <x-store.slider :name="$id" label="Opacity" :min="0" :max="10" :value="4" :disabled="$disabled" :error="$error ? 'Pick 8 or lower' : null" />
            @break
        @case('tag')
            <x-store.tag label="Blackout" :selectable="true" :selected="$selected" class="matrix-plain matrix-outline matrix-focus" />
            @break
        @case('tab')
            <x-store.tabs :tabs="$sgCellTabs" :initial="$selected ? $id.'-details' : $id.'-care'" aria-label="Tab {{ $state }}">
                <x-store.tab-panel :id="$id.'-details'"><p class="type-caption">Details panel</p></x-store.tab-panel>
                <x-store.tab-panel :id="$id.'-care'"><p class="type-caption">Care panel</p></x-store.tab-panel>
            </x-store.tabs>
            @break
        @case('link')
            <x-store.link href="#main" class="tap matrix-link matrix-focus inline-flex items-center text-primary-700 underline-offset-2">Read the guide</x-store.link>
            @break
        @case('accordion')
            <x-store.accordion :id="$id" :level="5" :items="$sgCellItems" />
            @break
        @case('card')
            <x-store.card variant="interactive" title="White pleated blind" :level="5" href="#main" :id="$id" :selected="$selected" class="matrix-plain matrix-outline matrix-focus">From a made-to-measure price</x-store.card>
            @break
        @case('list-row')
            <ul><x-store.list-row title="Order 1042" description="Shipped" href="#main" class="matrix-plain matrix-focus" /></ul>
            @break
        @case('option-card')
            <x-store.option-card name="Cotton" description="Soft and light" :selected="$selected" :disabled="$disabled" class="matrix-plain matrix-outline matrix-focus" />
            @break
        @case('chip')
            <x-store.chip :selected="$selected" :disabled="$disabled" class="matrix-plain matrix-outline matrix-focus">Blackout</x-store.chip>
            @break
        @case('content-switcher')
            <x-store.content-switcher :name="$id" label="View" :options="$options" :selected="$selected ? 'b' : 'a'" :disabled="$disabled" :error="$error ? 'Pick a view' : null" />
            @break
        @case('combobox')
            <x-store.combobox :name="$id" label="Type" :options="$options" :disabled="$disabled" :loading="$loading" :error="$error ? 'Pick a type' : null" />
            @break
        @case('address-autocomplete')
            <x-store.address-autocomplete :name="$id" :prefix="$id.'-'" label="Address" :fields="false" :disabled="$disabled" :hint="$error ? 'Pick one of the suggestions' : null" />
            @break
        @case('number-stepper')
            <x-store.number-stepper :name="$id" label="Width" :value="120" unit="cm" :disabled="$disabled" :error="$error ? 'Enter a width' : null" />
            @break
        @case('price-range')
            <x-store.price-range :name="$id" label="Price" :min="10000" :max="500000" :disabled="$disabled" :error="$error ? 'The lower price is above the higher one' : null" />
            @break
        @case('date-picker')
            <x-store.date-picker :name="$id" label="Date" value="2026-12-24" :disabled="$disabled" :error="$error ? 'Pick another day' : null" />
            @break
        @case('file-uploader')
            <x-store.file-uploader :name="$id" label="Photo" :accept="['.jpg']" :disabled="$disabled" :error="$error ? 'The file is too large' : null" />
            @break
        @case('coupon-field')
            <x-store.coupon-field :name="$id" :state="$sgCellState" :code="$state === 'default' ? null : 'WELCOME'" />
            @break
        @case('tree-view')
            <x-store.tree-view label="Categories" :selected="$selected ? $id.'-leaf' : null" :items="$sgCellItems2" />
            @break
        @case('tooltip')
            <x-store.tooltip :id="$id" text="Measured inside the frame"><x-store.button variant="secondary" class="matrix-plain matrix-focus">Width</x-store.button></x-store.tooltip>
            @break
        @case('toggletip')
            <x-store.toggletip :id="$id" text="Measured inside the frame" label="About the width" />
            @break
        @case('popover')
            <x-store.popover :id="$id" label="Details" title="Delivery"><p>Five to seven working days.</p></x-store.popover>
            @break
        @case('compare-toggle')
            <x-store.compare-toggle :id="$id" name="White pleated blind" url="/_styleguide/#main" />
            @break
        @case('quick-view-button')
            <x-store.quick-view-button product="01HZZZZZZZZZZZZZZZZZZZZZZZ" name="White pleated blind" />
            @break
        @case('load-more')
            <x-store.load-more :id="$id" :shown="12" :total="48" next-url="#main" :loading="$loading" />
            @break
        @case('stock-alert-form')
            <x-store.stock-alert-form :id="$id" action="requestStockAlert" :model="$id.'-email'" :sent="$state === 'success'" />
            @break
    @endswitch
</div>

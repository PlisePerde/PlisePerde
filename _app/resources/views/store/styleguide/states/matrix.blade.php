@php
    $states = ['default' => 'Default', 'hover' => 'Hover', 'active' => 'Active', 'focus' => 'Focus-visible', 'selected' => 'Selected', 'indeterminate' => 'Indeterminate', 'disabled' => 'Disabled', 'readonly' => 'Read-only', 'loading' => 'Loading', 'error' => 'Error', 'success' => 'Success'];
    $live = ['hover', 'active', 'focus'];
    $components = [
        'button' => ['label' => 'Button', 'states' => ['default', 'hover', 'active', 'focus', 'disabled', 'loading']],
        'input' => ['label' => 'Input', 'states' => ['default', 'focus', 'disabled', 'readonly', 'loading', 'error', 'success']],
        'select' => ['label' => 'Select', 'states' => ['default', 'focus', 'disabled', 'readonly', 'loading', 'error', 'success']],
        'checkbox' => ['label' => 'Checkbox', 'states' => ['default', 'hover', 'focus', 'selected', 'indeterminate', 'disabled', 'error']],
        'radio' => ['label' => 'Radio', 'states' => ['default', 'hover', 'focus', 'selected', 'disabled', 'error']],
        'switch' => ['label' => 'Switch', 'states' => ['default', 'selected', 'disabled', 'error']],
        'slider' => ['label' => 'Slider', 'states' => ['default', 'disabled', 'error']],
        'tag' => ['label' => 'Tag', 'states' => ['default', 'hover', 'active', 'focus', 'selected']],
        'tab' => ['label' => 'Tab', 'states' => ['default', 'hover', 'active', 'focus', 'selected']],
        'link' => ['label' => 'Link', 'states' => ['default', 'hover', 'active', 'focus']],
        'accordion' => ['label' => 'Accordion item', 'states' => ['default', 'hover', 'focus', 'selected']],
        'card' => ['label' => 'Interactive card', 'states' => ['default', 'hover', 'active', 'focus', 'selected']],
        'list-row' => ['label' => 'List row', 'states' => ['default', 'hover', 'active', 'focus']],
        'option-card' => ['label' => 'Option card', 'states' => ['default', 'hover', 'active', 'focus', 'selected', 'disabled']],
        'chip' => ['label' => 'Chip', 'states' => ['default', 'hover', 'focus', 'selected', 'disabled']],
        'content-switcher' => ['label' => 'Content switcher', 'states' => ['default', 'selected', 'disabled', 'error']],
        'combobox' => ['label' => 'Combobox', 'states' => ['default', 'focus', 'disabled', 'loading', 'error']],
        'address-autocomplete' => ['label' => 'Address autocomplete', 'states' => ['default', 'focus', 'disabled', 'error']],
        'number-stepper' => ['label' => 'Number stepper', 'states' => ['default', 'focus', 'disabled', 'error']],
        'price-range' => ['label' => 'Price range', 'states' => ['default', 'disabled', 'error']],
        'date-picker' => ['label' => 'Date picker', 'states' => ['default', 'focus', 'disabled', 'error']],
        'file-uploader' => ['label' => 'File uploader', 'states' => ['default', 'disabled', 'error']],
        'coupon-field' => ['label' => 'Coupon field', 'states' => ['default', 'loading', 'error', 'success']],
        'tree-view' => ['label' => 'Tree view', 'states' => ['default', 'selected']],
        'tooltip' => ['label' => 'Tooltip trigger', 'states' => ['default', 'hover', 'focus']],
        'toggletip' => ['label' => 'Toggletip', 'states' => ['default']],
        'popover' => ['label' => 'Popover', 'states' => ['default']],
        'compare-toggle' => ['label' => 'Compare toggle', 'states' => ['default']],
        'quick-view-button' => ['label' => 'Quick view button', 'states' => ['default']],
        'load-more' => ['label' => 'Load more', 'states' => ['default', 'loading']],
        'stock-alert-form' => ['label' => 'Stock alert form', 'states' => ['default', 'success']],
    ];
@endphp

<div class="state-matrix flex flex-col gap-6" data-state-matrix>
    <div class="flex flex-col gap-2">
        <h3 class="heading-card">State matrix</h3>
        <p class="max-w-3xl text-sm text-text-body">Every interactive component in every state it supports, drawn from the real component. Pseudo-class states cannot be set from markup, so a cell marked "pinned" carries data-force and the styleguide-only file state-matrix.css applies the same values the component's utilities use. Pinned states are a visual aid: the live behaviour (a real hover, a real press, keyboard focus, the native indeterminate flag) is only proven by using the control, so use Tab, the pointer and the keyboard on the default column as well. A dash means the component has no such state.</p>
    </div>
    @foreach ($components as $key => $definition)
        <section class="flex flex-col gap-3" aria-labelledby="matrix-{{ $key }}">
            <h4 id="matrix-{{ $key }}" class="mono-label text-text-strong">{{ $definition['label'] }}</h4>
            <div class="card-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($states as $state => $stateLabel)
                    <div class="flex min-w-0 flex-col gap-2 border border-border p-3" data-state-slot="{{ $key }}:{{ $state }}">
                        <span class="mono-label text-text-muted">{{ $stateLabel }}@if (in_array($state, $live, true)) (pinned)@endif</span>
                        @if (in_array($state, $definition['states'], true))
                            @include('store.styleguide.states.cell', ['component' => $key, 'state' => $state])
                        @else
                            <span class="text-text-subtle" aria-hidden="true">&mdash;</span>
                            <span class="sr-only">Not applicable</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
</div>

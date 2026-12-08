@php
    $iconScale = app(\App\Services\Store\Preview\TokenScales::class)->scale('--icon-size-');
    $iconScaleRows = array_map(static fn (array $step): array => ['size' => 'size="'.$step['suffix'].'"', 'class' => 'icon-'.$step['suffix'], 'value' => $step['value'], 'use' => $step['description']], $iconScale);
    $sgIconscaleColumns = ['size' => 'x-store.icon', 'class' => 'Class', 'value' => 'Size', 'use' => 'Use'];
@endphp

{{-- The one description of the icon sizes: x-store.icon size xs to xl, read from the --icon-size-* tokens. --}}
<div class="flex min-w-0 flex-col gap-stack" data-icon-scale>
    <x-store.data-table caption="Icon sizes" :columns="$sgIconscaleColumns" :rows="$iconScaleRows" :tabular="['size', 'class', 'value']" />
    <ul class="flex flex-wrap items-end gap-group">
        @foreach ($iconScale as $step)
            <li class="flex flex-col items-center gap-1"><x-store.icon name="shopping-bag" :size="$step['suffix']" /><span class="type-data">icon-{{ $step['suffix'] }}</span></li>
        @endforeach
    </ul>
</div>

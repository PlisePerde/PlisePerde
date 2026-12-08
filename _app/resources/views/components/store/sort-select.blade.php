@props(['name' => 'sort', 'options' => null, 'selected' => null, 'action' => null, 'preserve' => [], 'method' => 'get', 'disabled' => false, 'auto' => true])

@php
    $choices = $options ?? collect(app(\App\Services\Catalog\Listing\ListingSorts::class)->offered())->mapWithKeys(static fn (string $key): array => [$key => __('listing.sorts.'.$key)])->all();
    $selectAttributes = $attributes->except('class')->merge(['aria-label' => __('store.sort.label')])->merge($auto ? ['x-on:change' => 'submit'] : []);
@endphp

{{-- The sort control: a native select named by its aria-label, whose closed face reads the word “Sırala” while the default choice is picked styled by the shared control, inside a form so it works without scripts (a submit button shows only then); with scripts a change submits the form by itself. A Livewire page passes wire:model.live on the select instead of an action. --}}
<form method="{{ $method }}" @if ($action !== null) action="{{ $action }}" @endif x-data="sortSelect" {{ $attributes->only('class')->class('flex flex-wrap items-center gap-2') }} data-sort-select>
    @foreach ($preserve as $field => $value)
        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
    @endforeach
    <div class="relative min-w-0" data-sort-field>
        <x-store.select :name="$name" :options="$choices" :selected="$selected" :disabled="$disabled" :attributes="$selectAttributes" />
        <label class="sort-placeholder" for="{{ $name }}">{{ __('store.sort.label') }}</label>
    </div>
    <noscript><button type="submit" class="tap border border-border-strong bg-surface px-3 text-sm font-medium">{{ __('shopping.sort.apply') }}</button></noscript>
</form>

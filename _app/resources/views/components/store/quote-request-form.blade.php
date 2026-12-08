@props(['products' => [], 'action' => null, 'idPrefix' => 'quote', 'fieldErrors' => [], 'disabled' => false, 'readonly' => false, 'submitting' => false, 'success' => false, 'preview' => false, 'privacyHref' => null, 'title' => null, 'selectedProduct' => null])

@php
    $field = static fn (string $key): string => $idPrefix === '' ? $key : $idPrefix.'-'.$key;
    $error = static fn (string $key): ?string => $fieldErrors[$key] ?? null;
    $headingId = $field('title');
    $productOptions = ['' => __('corporate.form.choose')] + $products;
    $consentDescribed = trim(($privacyHref !== null ? $field('consent').'-note ' : '').($error('consent') !== null ? $field('consent').'-error' : '')) ?: null;
    $formTitle = $title ?? __('corporate.quote_form.title');
@endphp

{{-- A quote request, drawn without a back end: product of interest, the size in millimetres, a message and the contact details with a consent. The page that uses it posts it or wires a Livewire component to it. --}}
@if ($success)
    <x-store.alert variant="success" {{ $attributes }}>{{ __('corporate.quote_form.sent') }}</x-store.alert>
@else
    <form aria-labelledby="{{ $headingId }}" method="post" novalidate @if ($action !== null) action="{{ $action }}" @endif @if ($preview) x-data x-on:submit.prevent @endif {{ $attributes->class('flex min-w-0 max-w-2xl flex-col gap-field-gap') }} data-quote-request-form>
        @if ($action !== null)
            @csrf
        @endif
        <h2 id="{{ $headingId }}" class="type-section-title break-words">{{ $formTitle }}</h2>
        @if ($fieldErrors !== [])
            <x-store.alert variant="danger">{{ __('corporate.form.fix_errors') }}</x-store.alert>
        @endif
        <x-store.fieldset class="min-w-0" :legend="$formTitle" :legend-hidden="true" gap="gap-field-gap" :disabled="$disabled" :data-state="$disabled ? 'disabled' : ($readonly ? 'readonly' : 'editable')">
            <x-store.field :name="$field('product')" :label="__('corporate.quote_form.product')" :required="true" :error="$error('product')">
                <x-store.select :name="$field('product')" :options="$productOptions" :selected="$selectedProduct" :error="$error('product')" />
            </x-store.field>
            <div class="grid gap-field-gap sm:grid-cols-3">
                <x-store.field :name="$field('width')" :label="__('corporate.quote_form.width')" :hint="__('corporate.quote_form.unit_hint')" :error="$error('width')" :optional="true">
                    <x-store.input :name="$field('width')" type="number" inputmode="numeric" min="0" step="1" :hint="__('corporate.quote_form.unit_hint')" :error="$error('width')" :readonly="$readonly" />
                </x-store.field>
                <x-store.field :name="$field('height')" :label="__('corporate.quote_form.height')" :hint="__('corporate.quote_form.unit_hint')" :error="$error('height')" :optional="true">
                    <x-store.input :name="$field('height')" type="number" inputmode="numeric" min="0" step="1" :hint="__('corporate.quote_form.unit_hint')" :error="$error('height')" :readonly="$readonly" />
                </x-store.field>
                <x-store.field :name="$field('quantity')" :label="__('corporate.quote_form.quantity')" :error="$error('quantity')" :optional="true">
                    <x-store.input :name="$field('quantity')" type="number" inputmode="numeric" min="1" step="1" :error="$error('quantity')" :readonly="$readonly" />
                </x-store.field>
            </div>
            <x-store.field :name="$field('message')" :label="__('corporate.quote_form.message')" :optional="true" :error="$error('message')">
                <x-store.textarea :name="$field('message')" rows="4" :readonly="$readonly"  :error="$error('message')" />
            </x-store.field>
            <x-store.field :name="$field('name')" :label="__('corporate.form.name')" :required="true" :error="$error('name')">
                <x-store.input :name="$field('name')" autocomplete="name" :error="$error('name')" :readonly="$readonly" />
            </x-store.field>
            <div class="grid gap-field-gap sm:grid-cols-2">
                <x-store.field :name="$field('email')" :label="__('corporate.form.email')" :required="true" :error="$error('email')">
                    <x-store.input :name="$field('email')" type="email" inputmode="email" autocomplete="email" :error="$error('email')" :readonly="$readonly" />
                </x-store.field>
                <x-store.field :name="$field('phone')" :label="__('corporate.form.phone')" :optional="true" :error="$error('phone')">
                    <x-store.input :name="$field('phone')" type="tel" inputmode="tel" autocomplete="tel" :error="$error('phone')" :readonly="$readonly" />
                </x-store.field>
            </div>
            <div class="flex min-w-0 flex-col gap-title-desc-tight">
                <x-store.checkbox :name="$field('consent')" :label="__('corporate.quote_form.consent')" value="1" required :aria-describedby="$consentDescribed" :id="$field('consent')" :error="$error('consent')" />
                @if ($privacyHref !== null)
                    <p id="{{ $field('consent') }}-note"><x-store.link :href="$privacyHref" :standalone="true" class="type-body underline">{{ __('corporate.form.privacy') }}</x-store.link></p>
                @endif
            </div>
        </x-store.fieldset>
        <div><x-store.submit-button :id="$field('submit')" size="md" :disabled="(bool) $disabled" :loading="(bool) $submitting" :busy-label="__('corporate.form.sending')">{{ __('corporate.quote_form.submit') }}</x-store.submit-button></div>
    </form>
@endif

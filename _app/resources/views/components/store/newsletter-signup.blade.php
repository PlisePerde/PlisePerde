@props(['action' => null, 'idPrefix' => 'signup', 'title' => null, 'text' => null, 'error' => null, 'consentError' => null, 'sent' => false, 'disabled' => false, 'submitting' => false, 'preview' => false, 'privacyHref' => null])

@php
    $field = static fn (string $key): string => $idPrefix === '' ? $key : $idPrefix.'-'.$key;
    $headingId = $field('title');
@endphp

{{-- The compact, inline newsletter sign-up: an email, a consent and one button on a single line from the small breakpoint up. It only draws the form; the page decides where it is posted. --}}
<section aria-labelledby="{{ $headingId }}" {{ $attributes->class('flex min-w-0 flex-col gap-stack border border-border bg-surface-muted p-panel') }} data-newsletter-signup>
    <div class="flex min-w-0 flex-col gap-title-desc">
        <h2 id="{{ $headingId }}" class="type-section-title break-words">{{ $title ?? __('corporate.newsletter.title') }}</h2>
        @if ($text !== null)
            <p class="type-description">{{ $text }}</p>
        @endif
    </div>
    @if ($sent)
        <x-store.alert variant="success">{{ __('corporate.newsletter.sent') }}</x-store.alert>
    @else
        <form method="post" novalidate @if ($action !== null) action="{{ $action }}" @endif @if ($preview) x-data x-on:submit.prevent @endif class="flex flex-col gap-3">
            @if ($action !== null)
                @csrf
            @endif
            <x-store.fieldset class="min-w-0" :legend="$title ?? __('corporate.newsletter.title')" :legend-hidden="true" gap="gap-3" :disabled="$disabled">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                    <x-store.field :name="$field('email')" :label="__('corporate.form.email')" :hide-label="true" :error="$error" class="min-w-0 flex-1">
                        <x-store.input :name="$field('email')" type="email" inputmode="email" autocomplete="email" :placeholder="__('corporate.form.email')" :error="$error" />
                    </x-store.field>
                    <x-store.submit-button :id="$field('submit')" size="md" :disabled="(bool) $disabled" :loading="(bool) $submitting" :busy-label="__('corporate.form.sending')">{{ __('corporate.newsletter.submit') }}</x-store.submit-button>
                </div>
                <x-store.checkbox :name="$field('consent')" :id="$field('consent')" :label="__('corporate.newsletter.consent')" value="1" required :error="$consentError" />
                @if ($privacyHref !== null)
                    <p><x-store.link :href="$privacyHref" :standalone="true" class="type-body underline">{{ __('corporate.form.privacy') }}</x-store.link></p>
                @endif
            </x-store.fieldset>
        </form>
    @endif
</section>

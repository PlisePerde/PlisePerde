@php
    $contact = app(\App\Settings\ContactSettings::class);
    $rating = trim((string) $contact->google_rating);
    $count = (int) $contact->google_review_count;
    $url = trim((string) $contact->google_reviews_url);
    $shown = $rating !== '' && $count > 0 && str_starts_with($url, 'https://');
@endphp

{{-- The shop's Google rating (13.12.2026): the score and the number of reviews come from the contact settings, the link goes to the business profile. It is written on the page only; structured data never carries it (Google ignores a shop's own reviews there). --}}
@if ($shown)
    <x-store.link :href="$url" :mark="false" {{ $attributes->class('tap group flex min-w-0 max-w-full items-center gap-stack border border-text-inverse/20 bg-surface-inverse-sunken p-card-compact hover:border-action-primary focus-visible:border-action-primary') }} data-google-rating>
        <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-surface"><img src="{{ asset('images/google-g.svg') }}" alt="" width="24" height="24" class="size-6" loading="lazy" decoding="async"></span>
        <span class="flex min-w-0 flex-1 flex-col gap-1">
            <span class="flex flex-wrap items-center gap-x-2">
                <span class="type-section-title tabular-nums">{{ \App\Services\Reviews\RatingAverage::display($rating, app()->getLocale()) }}<span class="sr-only"> / 5</span></span>
                <x-store.stars :value="(float) $rating" />
            </span>
            <span class="type-caption wrap-anywhere">{{ trans_choice('store.footer_google', $count, ['count' => $count]) }} · <span class="whitespace-nowrap">{{ __('store.footer_google_cta') }}</span></span>
        </span>
        <x-store.icon name="arrow-top-right-on-square" size="sm" class="shrink-0" />
        <span class="sr-only">({{ __('external_link.opens_outside') }})</span>
    </x-store.link>
@endif

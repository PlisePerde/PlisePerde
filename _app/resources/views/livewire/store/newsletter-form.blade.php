<div>
@if ($open)
    @php
        $locale = app()->getLocale();
        $notice = app(\App\Services\Legal\LegalPages::class)->link('kvkk_notice', $locale);
        $consentText = app(\App\Services\Messaging\ConsentTexts::class)->body($locale);
    @endphp
    <section class="blueprint relative mt-section flex min-w-0 flex-col gap-stack border border-border p-panel" aria-labelledby="newsletter-heading">
        <x-store.corner-marks />
        <h2 id="newsletter-heading" class="type-section-title break-words">{{ __('newsletter.form.title') }}</h2>
        <p class="type-description max-w-prose">{{ __('newsletter.form.intro') }}</p>
        @if ($sent)
            <x-store.alert variant="success" data-form-done>{{ __('newsletter.form.sent') }}</x-store.alert>
        @else
            <form wire:submit="submit" class="flex max-w-xl min-w-0 flex-col gap-field-gap" novalidate>
                <x-store.error-summary />
                <x-store.honeypot model="website" />
                <x-store.turnstile />
                <x-store.field name="newsletterEmail" :label="__('newsletter.form.email')" :error="$errors->first('email') ?: null" :hide-label="true">
                    <x-store.input name="newsletterEmail" type="email" inputmode="email" autocomplete="email" wire:model="email" :placeholder="__('newsletter.form.email')" :error="$errors->first('email') ?: null" />
                </x-store.field>
                <div class="flex flex-col gap-2">
                    <x-store.checkbox name="newsletterAgreed" :label="__('newsletter.form.agree')" wire:model="agreed" :error="$errors->has('agreed') ? __('newsletter.form.agree_required') : null" />
                    @if ($consentText)
                        <p class="type-caption break-words">{{ $consentText }}</p>
                    @endif
                    @if ($notice)
                        <p class="type-body"><x-store.link :href="$notice['url']" class="tap inline-flex min-h-11 items-center underline">{{ __('newsletter.form.notice') }}</x-store.link></p>
                    @endif
                </div>
                @if ($failure)
                    <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
                @endif
                <div><x-store.button type="submit" variant="primary">{{ __('newsletter.form.submit') }}</x-store.button></div>
            </form>
        @endif
    </section>
@endif
</div>

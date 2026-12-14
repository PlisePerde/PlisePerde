@props(['live' => false, 'sent' => false, 'failure' => null, 'emailError' => null])

@php
    $locale = app()->getLocale();
    $notice = app(\App\Services\Legal\LegalPages::class)->link('kvkk_notice', $locale);
    // The same markup works as a plain form posted to the server and, with JavaScript, as the Livewire form that answers in place.
    $form = new \Illuminate\View\ComponentAttributeBag($live ? ['wire:submit' => 'submit'] : []);
    $emailBinding = $live ? ['wire:model' => 'email'] : ['value' => old('email')];
    $noticeLink = $notice === null ? null : new \Illuminate\Support\HtmlString('<a href="'.e($notice['url']).'" class="tap inline-flex items-center underline">'.e(__('newsletter.form.notice')).'</a>');
@endphp

{{-- The footer newsletter strip (IYS-08): a title and a line of text, an address and one button; the privacy notice is named under the form and the permission itself is given by the confirmation link (double opt-in). It is a real form, so it works without JavaScript. --}}
<section id="newsletter" aria-labelledby="newsletter-heading" class="min-w-0" data-footer-newsletter>
    @if ($sent)
        <h3 id="newsletter-heading" class="sr-only">{{ __('newsletter.form.title') }}</h3>
        <x-store.alert variant="success" data-form-done>{{ __('newsletter.form.sent') }}</x-store.alert>
    @else
        <div class="grid min-w-0 items-center gap-x-6 gap-y-stack lg:grid-cols-2">
            <div class="flex min-w-0 flex-col gap-title-desc">
                <h3 id="newsletter-heading" class="type-section-title break-words">{{ __('newsletter.form.title') }}</h3>
                <p class="type-description">{{ __('newsletter.form.intro') }}</p>
            </div>
            <form method="post" action="{{ route('newsletter.subscribe') }}" {{ $form->class('flex min-w-0 flex-col gap-title-desc') }} novalidate>
                @csrf
                <input type="hidden" name="locale" value="{{ $locale }}">
                @unless ($live)
                    <input type="hidden" name="return" value="{{ app(\App\Services\Store\Language\LanguageTargets::class)->for(request())[$locale] ?? '/' }}">
                @endunless
                <x-store.honeypot :model="$live ? 'website' : null" :name="$live ? null : 'website'" />
                <div class="flex min-w-0 items-start gap-2">
                    <x-store.field name="email" for="newsletterEmail" :label="__('newsletter.form.email')" :error="$emailError" :hide-label="true" class="flex-1">
                        <x-store.input name="email" id="newsletterEmail" type="email" inputmode="email" autocomplete="email" required :placeholder="__('newsletter.form.placeholder')" :error="$emailError" :attributes="new \Illuminate\View\ComponentAttributeBag($emailBinding)" />
                    </x-store.field>
                    <x-store.button type="submit" variant="primary">{{ __('newsletter.form.submit') }}</x-store.button>
                </div>
                @if ($noticeLink !== null)
                    <p class="type-caption">{!! str_replace(':notice', (string) $noticeLink, e(__('newsletter.form.consent_note', ['notice' => ':notice']))) !!}</p>
                @endif
                @if ($live)
                    <x-store.turnstile />
                @endif
                @if ($failure !== null)
                    <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
                @endif
            </form>
        </div>
    @endif
</section>

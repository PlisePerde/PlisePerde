<div class="flex min-w-0 flex-col gap-stack" data-contact-form>
    @if ($kinds !== [])
        <h2 class="type-section-title break-words">{{ __('contact_form.title') }}</h2>
        @if ($sent)
            <x-store.alert variant="success" data-form-done>{{ __('contact_form.sent') }}</x-store.alert>
        @else
            @if (count($kinds) > 1)
                <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('contact_form.title') }}">
                    @foreach ($kinds as $choice)
                        <x-store.option-pill :selected="$kind === $choice" class="min-h-11" wire:click="$set('kind', '{{ $choice }}')" wire:key="kind-{{ $choice }}">{{ __('contact_form.kinds.'.$choice) }}</x-store.option-pill>
                    @endforeach
                </div>
            @endif
            <form wire:submit="submit" class="flex min-w-0 flex-col gap-field-gap" novalidate>
                <x-store.error-summary />
                <x-store.honeypot model="website" />
                <x-store.turnstile />
                @if ($topics !== [])
                    <x-store.field name="topic" :label="__('contact_form.fields.topic')" :error="$errors->first('topic') ?: null">
                        <x-store.select name="topic" wire:model="topic" :options="['' => '—'] + array_combine($topics, $topics)" :error="$errors->first('topic') ?: null" />
                    </x-store.field>
                @endif
                <x-store.field name="name" :label="__('contact_form.fields.name')" :error="$errors->first('name') ?: null">
                    <x-store.input name="name" wire:model="name" autocomplete="name" maxlength="150" :error="$errors->first('name') ?: null" />
                </x-store.field>
                @if ($kind === \App\Models\ContactMessage::CALLBACK)
                    <x-store.field name="phone" :label="__('contact_form.fields.phone')" :error="$errors->first('phone') ?: null">
                        <x-store.phone-input :countries="$this->phoneCountryOptions()" :country="$phoneCountry" :error="$errors->first('phone') ?: null" />
                    </x-store.field>
                    <x-store.field name="preferredTime" :optional="true" :label="__('contact_form.fields.preferred_time')" :error="$errors->first('preferredTime') ?: null">
                        <x-store.input name="preferredTime" wire:model="preferredTime" maxlength="100" :error="$errors->first('preferredTime') ?: null" />
                    </x-store.field>
                @else
                    <x-store.field name="email" :label="__('contact_form.fields.email')" :error="$errors->first('email') ?: null">
                        <x-store.input name="email" type="email" wire:model="email" autocomplete="email" maxlength="254" :error="$errors->first('email') ?: null" />
                    </x-store.field>
                @endif
                <x-store.field name="message" :optional="$kind === \App\Models\ContactMessage::CALLBACK" :label="__('contact_form.fields.message')" :error="$errors->first('message') ?: null">
                    <x-store.textarea name="message" wire:model="message" rows="5" maxlength="2000" :error="$errors->first('message') ?: null" />
                </x-store.field>
                @if ($failure)
                    <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
                @endif
                <p class="type-caption">
                    {{ __('contact_form.privacy') }}
                    @if ($privacyLink = app(\App\Services\Legal\LegalPages::class)->link('privacy_policy', app()->getLocale()))
                        <x-store.link :href="$privacyLink['url']" class="tap inline-flex items-center underline">{{ $privacyLink['label'] }}</x-store.link>
                    @endif
                </p>
                <x-store.button type="submit" variant="primary" class="w-full" wire:loading.attr="disabled" data-contact-submit>{{ __('contact_form.send') }}</x-store.button>
            </form>
        @endif
    @endif
</div>

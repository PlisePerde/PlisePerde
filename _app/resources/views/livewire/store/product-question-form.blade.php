<div>
    @if ($sent)
        <x-store.alert variant="success" data-form-done>{{ __('store.questions.sent') }}</x-store.alert>
    @else
        <form wire:submit="ask" novalidate class="flex max-w-xl min-w-0 flex-col gap-field-gap">
            <x-store.honeypot model="website" />
            <x-store.turnstile />
            @guest
                <x-store.field name="name" :label="__('store.questions.name')" :error="$errors->first('name') ?: null"><x-store.input name="name" wire:model="name" maxlength="100" :error="$errors->first('name') ?: null" /></x-store.field>
                <x-store.field name="email" :label="__('store.questions.email')" :hint="__('store.questions.email_hint')" :error="$errors->first('email') ?: null"><x-store.input name="email" type="email" wire:model="email" maxlength="254" required :hint="__('store.questions.email_hint')" :error="$errors->first('email') ?: null" /></x-store.field>
            @endguest
            <x-store.field name="question" :label="__('store.questions.question')" :error="$errors->first('question') ?: null"><x-store.textarea name="question" wire:model="question" rows="4" maxlength="5000" required :error="$errors->first('question') ?: null" /></x-store.field>
            @if ($failure)
                <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
            @endif
            <x-store.privacy-notice />
            <x-store.button type="submit" variant="primary">{{ __('store.questions.submit') }}</x-store.button>
        </form>
    @endif
</div>

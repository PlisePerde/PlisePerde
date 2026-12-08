<div class="flex max-w-2xl min-w-0 flex-col gap-group">
    @if ($sent)
        <x-store.alert variant="success" data-form-done>{{ __('privacy_request.form.sent') }}</x-store.alert>
    @else
        <form wire:submit="submit" class="flex min-w-0 flex-col gap-field-gap" novalidate>
            <x-store.error-summary />
            <x-store.honeypot model="website" />
            <x-store.turnstile />
            <x-store.field name="email" :label="__('privacy_request.form.email')" :error="$errors->first('email') ?: null">
                <x-store.input name="email" type="email" wire:model="email" autocomplete="email" :error="$errors->first('email') ?: null" />
            </x-store.field>
            <x-store.field name="kind" :label="__('privacy_request.form.kind')" :error="$errors->first('kind') ?: null">
                <x-store.select name="kind" wire:model="kind" :error="$errors->first('kind') ?: null">
                    <option value="">—</option>
                    @foreach (\App\Services\Privacy\PrivacyRequests::KINDS as $kind)
                        <option value="{{ $kind }}">{{ __('privacy_request.form.kinds.'.$kind) }}</option>
                    @endforeach
                </x-store.select>
            </x-store.field>
            <x-store.field name="description" :label="__('privacy_request.form.description')" :error="$errors->first('description') ?: null">
                <x-store.textarea name="description" wire:model="description" rows="5" :error="$errors->first('description') ?: null" />
            </x-store.field>
            @if ($failure)
                <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
            @endif
            <x-store.button type="submit" variant="primary">{{ __('privacy_request.form.submit') }}</x-store.button>
            <x-store.privacy-notice />
        </form>
    @endif
</div>

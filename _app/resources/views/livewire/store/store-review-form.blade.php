<div class="flex min-w-0 flex-col gap-stack">
    @if ($done)
        <x-store.alert variant="success" data-form-done>{{ __('store_review_form.thanks') }}</x-store.alert>
    @elseif ($this->open)
        <h2 class="type-section-title break-words">{{ __('store_review_form.heading') }}</h2>
        <form wire:submit="submit" class="flex min-w-0 flex-col gap-field-gap" novalidate>
            <x-store.error-summary />
            <x-store.field name="store-rating" :label="__('store_review_form.rating')">
                <x-store.select name="store-rating" wire:model="rating">
                    @foreach ([5, 4, 3, 2, 1] as $value)
                        <option value="{{ $value }}">{{ str_repeat('★', $value) }}</option>
                    @endforeach
                </x-store.select>
            </x-store.field>
            @foreach ($partNames as $part)
                <x-store.field :name="'store-part-'.$part" :label="__('store_review_form.'.$part)">
                    <x-store.select :name="'store-part-'.$part" wire:model="parts.{{ $part }}">
                        <option value="">{{ __('store_review_form.not_rated') }}</option>
                        @foreach ([5, 4, 3, 2, 1] as $value)
                            <option value="{{ $value }}">{{ str_repeat('★', $value) }}</option>
                        @endforeach
                    </x-store.select>
                </x-store.field>
            @endforeach
            <x-store.field name="store-body" :label="__('store_review_form.body')" :error="$errors->first('body') ?: null">
                <x-store.textarea name="store-body" wire:model="body" rows="4" :error="$errors->first('body') ?: null" />
            </x-store.field>
            <x-store.checkbox name="store-anonymous" :label="__('store.review_form.anonymous')" wire:model="anonymous" />
            <x-store.privacy-notice />
            <x-store.button type="submit" variant="secondary">{{ __('store_review_form.submit') }}</x-store.button>
        </form>
    @endif
</div>

<div class="flex min-w-0 flex-col gap-group">
    @if ($done)
        <x-store.alert variant="success" data-form-done>{{ __('store.review_form.thanks') }}</x-store.alert>
    @endif
    @if ($this->lines === [])
        <p class="type-description">{{ __('store.review_form.nothing_left') }}</p>
    @else
        <form wire:submit="submit" class="flex min-w-0 flex-col gap-field-gap" novalidate>
            <x-store.error-summary />
            <x-store.field name="itemId" :label="__('store.review_form.line')">
                <x-store.select name="itemId" wire:model="itemId">
                    <option value="">{{ __('store.review_form.choose') }}</option>
                    @foreach ($this->lines as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-store.select>
            </x-store.field>
            <x-store.field name="rating" :label="__('store.review_form.rating')">
                <x-store.select name="rating" wire:model="rating">
                    @foreach ([5, 4, 3, 2, 1] as $value)
                        <option value="{{ $value }}">{{ str_repeat('★', $value) }}</option>
                    @endforeach
                </x-store.select>
            </x-store.field>
            <x-store.field name="title" :label="__('store.review_form.title')" :hint="__('product_reviews.form.optional')">
                <x-store.input name="title" wire:model="title" maxlength="{{ $titleMax }}" />
            </x-store.field>
            <x-store.field name="body" :label="__('store.review_form.body')" :hint="__('product_reviews.form.optional')">
                <x-store.textarea name="body" wire:model="body" rows="5" maxlength="{{ $bodyMax }}" />
            </x-store.field>
            @if ($maxPhotos > 0)
                <x-store.file-uploader name="photos" :label="__('store.review_form.photos')" :hint="trans_choice('store.review_form.photos_hint', $maxPhotos, ['count' => $maxPhotos])" :error="$errors->first('photos') ?: $errors->first('photos.*') ?: null" :accept="app(\App\Services\Security\UploadImageTypes::class)->mimes()" :max-bytes="app(\App\Settings\SecuritySettings::class)->uploadFieldLimitKilobytes() * 1024" :max-files="$maxPhotos" wire:model="photos" />
                <x-store.checkbox name="galleryConsent" :label="__('gallery.consent')" wire:model="galleryConsent" />
            @endif
            <x-store.checkbox name="anonymous" :label="__('store.review_form.anonymous')" wire:model="anonymous" />
            <x-store.privacy-notice />
            <x-store.button type="submit" variant="primary">{{ __('store.review_form.submit') }}</x-store.button>
        </form>
    @endif

    @if ($storeDone)
        <x-store.alert variant="success" data-form-done>{{ __('product_reviews.form.store_thanks') }}</x-store.alert>
    @elseif ($storeOpen)
        <section class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack" aria-labelledby="store-review-heading" data-store-review-form>
            <h2 id="store-review-heading" class="type-section-title break-words">{{ __('product_reviews.form.store_title') }}</h2>
            <p class="type-description">{{ __('product_reviews.form.store_intro') }}</p>
            <form wire:submit="submitStoreReview" class="flex min-w-0 flex-col gap-field-gap" novalidate>
                <x-store.error-summary />
                @foreach (array_filter(['storeRating' => 'store_rating', 'deliveryRating' => 'delivery', 'communicationRating' => 'communication', 'installationRating' => $fitted ? 'installation' : null]) as $property => $label)
                    <x-store.field :name="$property" :label="__('product_reviews.form.'.$label)">
                        <x-store.select :name="$property" wire:model="{{ $property }}">
                            <option value="">{{ $property === 'storeRating' ? __('store.review_form.choose') : __('product_reviews.form.not_rated') }}</option>
                            @foreach ([5, 4, 3, 2, 1] as $value)
                                <option value="{{ $value }}">{{ str_repeat('★', $value) }}</option>
                            @endforeach
                        </x-store.select>
                    </x-store.field>
                @endforeach
                <x-store.field name="storeBody" :label="__('product_reviews.form.store_body')">
                    <x-store.textarea name="storeBody" wire:model="storeBody" rows="4" maxlength="{{ config('reviews.store_review_body_max_chars') }}" />
                </x-store.field>
                <x-store.privacy-notice />
                <x-store.button type="submit" variant="secondary">{{ __('product_reviews.form.store_submit') }}</x-store.button>
            </form>
        </section>
    @endif
</div>

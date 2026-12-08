<div id="{{ \App\Services\Warranty\WarrantyCertificate::SERVICE_ANCHOR }}" class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack empty:hidden" data-order-service>
    @if ($delivered || $requests !== [])
        <h2 class="type-section-title break-words">{{ __('returns.service_panel.title') }}</h2>
        @if ($message)
            <x-store.alert :variant="$failed ? 'danger' : 'info'">{{ $message }}</x-store.alert>
        @endif

        @foreach ($requests as $request)
            <div class="flex min-w-0 flex-col gap-stack border border-border p-card break-words" wire:key="service-{{ $request['id'] }}">
                <p class="type-card-title">{{ $request['fault'] }} · {{ $request['status'] }}</p>
                @foreach ($request['messages'] as $text)
                    <p class="type-body">{{ $text }}</p>
                @endforeach
                @if ($request['offer'])
                    <p class="type-body">{{ $request['offer'] }}</p>
                    @if ($request['decision'])
                        <p class="type-body">{{ $request['decision'] }}</p>
                    @endif
                @endif
                @if ($request['can_decide'])
                    <div class="flex flex-wrap gap-action">
                        <x-store.button type="button" variant="primary" wire:click="answerPaidWork('{{ $request['id'] }}', true)">{{ __('returns.paid_work.approve') }}</x-store.button>
                        <x-store.button type="button" variant="secondary" wire:click="answerPaidWork('{{ $request['id'] }}', false)">{{ __('returns.paid_work.decline') }}</x-store.button>
                    </div>
                @endif
                @if ($request['can_reply'])
                    <form wire:submit="reply('{{ $request['id'] }}')" class="flex min-w-0 flex-col gap-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
                        <x-store.error-summary />
                        <x-store.field :name="'service-reply-'.$request['id']" :label="__('returns.page.reply_message')" :error="$errors->first('replies.'.$request['id']) ?: null">
                            <x-store.textarea :name="'service-reply-'.$request['id']" wire:model="replies.{{ $request['id'] }}" rows="2" maxlength="2000" />
                        </x-store.field>
                        <x-store.submit-button :id="'service-reply-submit-'.$request['id']" variant="secondary" size="md" :target="'reply(\''.$request['id'].'\')'" :slow-message="__('ds2_checkout.still_processing')">{{ __('returns.page.reply') }}</x-store.submit-button>
                    </form>
                @endif
            </div>
        @endforeach

        @if ($delivered && ! $open)
            <p class="type-body">{{ __('returns.service_panel.intro') }}</p>
            <div><x-store.button class="max-sm:w-full" type="button" variant="secondary" wire:click="start">{{ __('returns.service_panel.title') }}</x-store.button></div>
        @elseif ($delivered)
            <form wire:submit="submit" class="flex min-w-0 flex-col gap-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
                <x-store.error-summary />
                <x-store.field name="service-line" :label="__('returns.service_panel.line')" :error="$errors->first('line') ?: null" required>
                    <x-store.select name="service-line" wire:model="line" :options="['' => '—'] + $lines" />
                </x-store.field>
                <x-store.field name="service-fault" :label="__('returns.service_panel.fault')" :error="$errors->first('fault') ?: null" required>
                    <x-store.select name="service-fault" wire:model="fault" :options="['' => '—'] + $faults" />
                </x-store.field>
                <x-store.field name="service-description" :label="__('returns.service_panel.description')" :error="$errors->first('description') ?: null" required>
                    <x-store.textarea name="service-description" wire:model="description" rows="4" maxlength="2000" />
                </x-store.field>
                <div class="grid grid-cols-1 gap-stack sm:grid-cols-2">
                    <x-store.field name="service-name" :label="__('returns.service_panel.contact_name')" :error="$errors->first('contactName') ?: null" required>
                        <x-store.input name="service-name" wire:model="contactName" autocomplete="name" />
                    </x-store.field>
                    <x-store.field name="service-phone" :label="__('returns.service_panel.contact_phone')" :error="$errors->first('contactPhone') ?: null" required>
                        <x-store.input name="service-phone" type="tel" wire:model="contactPhone" autocomplete="tel" />
                    </x-store.field>
                </div>
                <x-store.file-uploader name="service-photos" :label="__('ds2_checkout.upload.photos')" :error="$errors->first('photos') ?: ($errors->first('photos.*') ?: null)" :accept="['image/jpeg', 'image/png', 'image/webp']" :max-bytes="app(\App\Settings\SecuritySettings::class)->uploadFieldLimitKilobytes() * 1024" :max-files="app(\App\Settings\ReturnSettings::class)->max_photos" wire:model="photos" />
                <x-store.file-uploader name="service-videos" :label="__('ds2_checkout.upload.videos')" :error="$errors->first('videos') ?: ($errors->first('videos.*') ?: null)" :accept="['video/mp4', 'video/quicktime', 'video/webm']" :max-bytes="app(\App\Services\Service\ServiceVideos::class)->limitKilobytes() * 1024" :max-files="2" wire:model="videos" />
                <x-store.submit-button id="service-submit" variant="primary" size="md" target="submit" :slow-message="__('ds2_checkout.still_processing')">{{ __('returns.service_panel.submit') }}</x-store.submit-button>
            </form>
        @endif
    @endif
</div>

{{-- The FAQ finder (spec 097 design.md): a search through every answer of the site beside the page's own questions. The page's questions are printed by the server and stand without JavaScript; a search replaces them with the answers it finds, each naming the page it stands on; when nothing fits, the visitor asks. --}}
<div class="min-w-0 lg:grid lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)] lg:gap-x-section" data-faq-finder>
    <div class="flex min-w-0 flex-col gap-group self-start lg:sticky lg:top-24">
        <p class="type-body text-text-muted">{{ __('faq_finder.intro') }}</p>
        <x-store.input-group name="faq-search" :label="__('faq_finder.search.label')" icon-start="magnifying-glass" :clearable="true" :placeholder="__('faq_finder.search.placeholder')" maxlength="100" role="searchbox" inputmode="search" autocomplete="off" enterkeyhint="search" wire:model.live.debounce.300ms="query" data-faq-search />
        <p class="type-caption min-h-5 text-text-muted" role="status" aria-live="polite" data-faq-count>
            @if ($searching)
                {{ trans_choice('faq_finder.search.found', count($results), ['count' => count($results)]) }}
            @endif
        </p>
        <div class="hidden flex-col items-start gap-title-desc border-t border-border pt-group lg:flex" data-faq-ask-aside>
            <p class="type-label text-text-strong">{{ __('faq_finder.ask.title') }}</p>
            <p class="type-caption text-text-muted">{{ __('faq_finder.ask.text') }}</p>
            <x-store.button variant="secondary" size="sm" class="mt-2" wire:click="startAsking" data-faq-ask>{{ __('faq_finder.ask.button') }}</x-store.button>
        </div>
    </div>

    <div class="mt-group min-w-0 lg:mt-0" wire:loading.class="opacity-60" wire:target="query" data-faq-panel>
        @if ($sent)
            <x-store.alert variant="success" class="mb-group" data-faq-sent>{{ __('faq_finder.form.sent') }}</x-store.alert>
        @endif

        @if ($asking)
            <form wire:submit="send" novalidate class="flex min-w-0 flex-col gap-field-gap border border-border bg-surface p-card" data-faq-form>
                <div class="flex flex-col gap-title-desc">
                    <h3 class="type-card-title text-text-strong">{{ __('faq_finder.form.title') }}</h3>
                    <p class="type-caption text-text-muted">{{ __('faq_finder.form.text') }}</p>
                </div>
                <x-store.honeypot model="website" />
                <x-store.turnstile />
                <x-store.field name="faq-question" :label="__('faq_finder.form.question')" :error="$errors->first('question') ?: null"><x-store.textarea name="faq-question" wire:model="question" rows="4" :maxlength="config('faq.question_max_chars')" required :error="$errors->first('question') ?: null" /></x-store.field>
                <div class="grid min-w-0 gap-field-gap sm:grid-cols-2">
                    <x-store.field name="faq-name" :label="__('faq_finder.form.name')" :error="$errors->first('name') ?: null"><x-store.input name="faq-name" wire:model="name" autocomplete="name" maxlength="100" required :error="$errors->first('name') ?: null" /></x-store.field>
                    <x-store.field name="faq-email" :label="__('faq_finder.form.email')" :hint="__('faq_finder.form.email_hint')" :error="$errors->first('email') ?: null"><x-store.input name="faq-email" type="email" wire:model="email" autocomplete="email" maxlength="254" required :hint="__('faq_finder.form.email_hint')" :error="$errors->first('email') ?: null" /></x-store.field>
                </div>
                @if ($failure)
                    <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
                @endif
                <x-store.privacy-notice />
                <div class="flex flex-wrap items-center gap-3">
                    <x-store.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="send" data-faq-send>{{ __('faq_finder.form.submit') }}</x-store.button>
                    <x-store.button variant="link" wire:click="$set('asking', false)">{{ __('faq_finder.form.cancel') }}</x-store.button>
                </div>
            </form>
        @elseif ($searching)
            @if ($results !== [])
                <x-store.accordion id="faq-results" :level="3" :multiple="true" :items="$entries" data-faq-results />
            @else
                <div class="flex min-w-0 flex-col items-start gap-group border border-border bg-surface p-card" data-faq-empty>
                    <div class="flex flex-col gap-title-desc">
                        <h3 class="type-card-title text-text-strong">{{ __('faq_finder.empty.title') }}</h3>
                        <p class="type-body text-text-muted">{{ __('faq_finder.empty.text') }}</p>
                    </div>
                    <x-store.button variant="primary" wire:click="startAsking" data-faq-ask>{{ __('faq_finder.ask.button') }}</x-store.button>
                </div>
            @endif
        @else
            <x-store.faq :items="$items" id="page-faq" :bare="true" :level="2" />
        @endif

        @unless ($asking)
            <div class="mt-group flex flex-col items-start gap-title-desc border-t border-border pt-group lg:hidden" data-faq-ask-foot>
                <p class="type-label text-text-strong">{{ __('faq_finder.ask.title') }}</p>
                <p class="type-caption text-text-muted">{{ __('faq_finder.ask.text') }}</p>
                <x-store.button variant="secondary" class="mt-2 w-full sm:w-auto" wire:click="startAsking" data-faq-ask>{{ __('faq_finder.ask.button') }}</x-store.button>
            </div>
        @endunless
    </div>
</div>

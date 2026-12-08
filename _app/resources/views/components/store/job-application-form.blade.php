@props(['roles' => [], 'action' => null, 'idPrefix' => 'job', 'fieldErrors' => [], 'disabled' => false, 'readonly' => false, 'submitting' => false, 'success' => false, 'preview' => false, 'privacyHref' => null, 'title' => null, 'selectedRole' => null])

@php
    $field = static fn (string $key): string => $idPrefix === '' ? $key : $idPrefix.'-'.$key;
    $error = static fn (string $key): ?string => $fieldErrors[$key] ?? null;
    $headingId = $field('title');
    $roleOptions = ['' => __('corporate.form.choose')] + $roles;
    $consentDescribed = trim(($privacyHref !== null ? $field('consent').'-note ' : '').($error('consent') !== null ? $field('consent').'-error' : '')) ?: null;
    $formTitle = $title ?? __('corporate.job_form.title');
@endphp

{{-- A job application, drawn without a back end (design-system.md §8): the page that uses it posts the form or wires a Livewire component to it. The CV uses the shared file uploader. --}}
@if ($success)
    <x-store.alert variant="success" {{ $attributes }}>{{ __('corporate.job_form.sent') }}</x-store.alert>
@else
    <form aria-labelledby="{{ $headingId }}" method="post" novalidate enctype="multipart/form-data" @if ($action !== null) action="{{ $action }}" @endif @if ($preview) x-data x-on:submit.prevent @endif {{ $attributes->class('flex min-w-0 max-w-2xl flex-col gap-field-gap') }} data-job-application-form>
        @if ($action !== null)
            @csrf
        @endif
        <h2 id="{{ $headingId }}" class="type-section-title break-words">{{ $formTitle }}</h2>
        @if ($fieldErrors !== [])
            <x-store.alert variant="danger">{{ __('corporate.form.fix_errors') }}</x-store.alert>
        @endif
        <x-store.fieldset class="min-w-0" :legend="$formTitle" :legend-hidden="true" gap="gap-field-gap" :disabled="$disabled" :data-state="$disabled ? 'disabled' : ($readonly ? 'readonly' : 'editable')">
            <x-store.field :name="$field('name')" :label="__('corporate.form.name')" :required="true" :error="$error('name')">
                <x-store.input :name="$field('name')" autocomplete="name" :error="$error('name')" :readonly="$readonly" />
            </x-store.field>
            <div class="grid gap-field-gap sm:grid-cols-2">
                <x-store.field :name="$field('email')" :label="__('corporate.form.email')" :required="true" :error="$error('email')">
                    <x-store.input :name="$field('email')" type="email" inputmode="email" autocomplete="email" :error="$error('email')" :readonly="$readonly" />
                </x-store.field>
                <x-store.field :name="$field('phone')" :label="__('corporate.form.phone')" :optional="true" :error="$error('phone')">
                    <x-store.input :name="$field('phone')" type="tel" inputmode="tel" autocomplete="tel" :error="$error('phone')" :readonly="$readonly" />
                </x-store.field>
            </div>
            <x-store.field :name="$field('role')" :label="__('corporate.job_form.role')" :required="true" :error="$error('role')">
                <x-store.select :name="$field('role')" :options="$roleOptions" :selected="$selectedRole" :error="$error('role')" />
            </x-store.field>
            <x-store.field :name="$field('note')" :label="__('corporate.job_form.note')" :hint="__('corporate.job_form.note_hint')" :optional="true" :error="$error('note')">
                <x-store.textarea :name="$field('note')" rows="5" :readonly="$readonly" :hint="__('corporate.job_form.note_hint')" :error="$error('note')" />
            </x-store.field>
            <x-store.file-uploader :name="$field('cv')" :label="__('corporate.job_form.cv')" :accept="['.pdf', '.doc', '.docx']" :max-bytes="5242880" :required="true" :error="$error('cv')" :disabled="$disabled || $readonly" />
            <div class="flex min-w-0 flex-col gap-title-desc-tight">
                <x-store.checkbox :name="$field('consent')" :label="__('corporate.job_form.consent')" value="1" required :aria-describedby="$consentDescribed" :id="$field('consent')" :error="$error('consent')" />
                @if ($privacyHref !== null)
                    <p id="{{ $field('consent') }}-note"><x-store.link :href="$privacyHref" :standalone="true" class="type-body underline">{{ __('corporate.form.privacy') }}</x-store.link></p>
                @endif
            </div>
        </x-store.fieldset>
        <div><x-store.submit-button :id="$field('submit')" size="md" :disabled="(bool) $disabled" :loading="(bool) $submitting" :busy-label="__('corporate.form.sending')">{{ __('corporate.job_form.submit') }}</x-store.submit-button></div>
    </form>
@endif

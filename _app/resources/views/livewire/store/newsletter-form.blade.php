<div>
@if ($open)
    <x-store.newsletter-band :live="true" :sent="$sent" :failure="$failure" :email-error="$errors->first('email') ?: null" />
@endif
</div>

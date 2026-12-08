@props(['lines', 'step', 'pieces', 'number', 'email'])

{{-- The two steps of the online withdrawal function: name the pieces, then confirm. --}}
<div class="flex min-w-0 flex-col gap-stack border border-border-strong p-card break-words" data-withdrawal-statement>
    <h3 class="type-card-title">{{ __('withdrawal.title') }}</h3>
    <p class="type-body">{{ __('withdrawal.statement', ['number' => $number]) }}</p>
    @if ($step === 1)
        @foreach ($lines as $itemId => $line)
            <x-store.field :name="'withdraw-'.$itemId" :label="__('returns.form.quantity', ['title' => $line->title])" :hint="__('returns.form.available', ['count' => $line->available])" wire:key="withdraw-{{ $itemId }}">
                <x-store.input :name="'withdraw-'.$itemId" type="number" inputmode="numeric" min="0" :max="$line->available" wire:model="withdrawalPieces.{{ $itemId }}" />
            </x-store.field>
        @endforeach
        <div class="flex flex-wrap gap-action">
            <x-store.button class="max-sm:w-full" type="button" variant="primary" wire:click="reviewWithdrawal">{{ __('withdrawal.continue') }}</x-store.button>
            <x-store.button class="max-sm:w-full" type="button" variant="ghost" wire:click="closeWithdrawal">{{ __('store.close') }}</x-store.button>
        </div>
    @else
        <ul class="type-body flex flex-col gap-list-item">
            @foreach ($lines as $itemId => $line)
                @if ((int) ($pieces[$itemId] ?? 0) > 0)
                    <li>{{ min($line->available, (int) $pieces[$itemId]) }} × {{ $line->title }}</li>
                @endif
            @endforeach
        </ul>
        @if ($email !== null)
            <p class="type-body">{{ __('withdrawal.confirmation_to', ['email' => $email]) }}</p>
        @endif
        <div class="flex flex-wrap gap-action">
            <x-store.button class="max-sm:w-full" type="button" variant="primary" wire:click="confirmWithdrawal" wire:loading.attr="disabled">{{ __('withdrawal.confirm') }}</x-store.button>
            <x-store.button class="max-sm:w-full" type="button" variant="ghost" wire:click="startWithdrawal">{{ __('withdrawal.back') }}</x-store.button>
        </div>
    @endif
</div>

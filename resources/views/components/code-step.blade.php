@props(['phone', 'button'])
<form wire:submit="submit" wire:key="step-code" class="stack">
    <p>Подтвердите номер {{ \App\Support\Phone::normalize($phone) }}. Тестовый код: {{ config('booking.phone_test_code') }}</p>
    <x-field name="code" label="Код" inputmode="numeric" autocomplete="one-time-code" maxlength="4" x-init="$el.focus()" />
    <button wire:loading.attr="disabled">{{ $button }}</button>
    <button type="button" class="link" wire:click="changeDetails">Изменить данные</button>
</form>

<div>
    <h1>Вход</h1>
    @if ($codeSent)
        <x-code-step :phone="$phone" button="Войти" />
    @else
        <form wire:submit="sendCode" wire:key="step-details" class="stack">
            <x-field name="phone" label="Телефон" type="tel" placeholder="+7 900 123-45-67" autocomplete="tel" />
            <button wire:loading.attr="disabled">Получить код</button>
        </form>
        <p>Хотите принимать записи? <a href="{{ route('register') }}">Создать расписание</a></p>
    @endif
</div>

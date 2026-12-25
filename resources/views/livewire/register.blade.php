<div>
    <h1>Регистрация</h1>
    @if ($codeSent)
        <x-code-step :phone="$phone" button="Продолжить" />
    @else
        <form wire:submit="sendCode" wire:key="step-details" class="stack">
            <x-field name="firstName" label="Имя" autocomplete="given-name" />
            <x-field name="lastName" label="Фамилия" autocomplete="family-name" />
            <x-field name="phone" label="Телефон" type="tel" placeholder="+7 900 123-45-67" autocomplete="tel" />
            <x-field name="businessName" label="Название бизнеса (необязательно)" autocomplete="organization" />
            <button wire:loading.attr="disabled">Получить код</button>
        </form>
        <p>Уже есть расписание? <a href="{{ route('login') }}">Войти</a></p>
    @endif
</div>

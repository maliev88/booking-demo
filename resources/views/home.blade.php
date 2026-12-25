<x-layouts::app>
    <h1>Запись клиентов по ссылке</h1>
    <p>Укажите рабочие дни и часы, получите ссылку и отправьте её клиентам.</p>
    <div class="stack">
        <a class="button" href="{{ auth()->check() ? route('schedule') : route('register') }}">Создать расписание</a>
        <a class="button secondary" href="{{ route('my') }}">Мои записи</a>
    </div>
</x-layouts::app>

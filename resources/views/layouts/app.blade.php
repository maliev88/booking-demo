<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}?v={{ filemtime(public_path('app.css')) }}">
</head>
<body>
    <header>
        <a href="{{ route('home') }}" class="brand">{{ config('app.name') }}</a>
        <nav>
            @auth
                <a href="{{ route('schedule') }}">Расписание</a>
                <a href="{{ route('my') }}">Мои записи</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="link">Выйти</button></form>
            @else
                <a href="{{ route('login') }}">Войти</a>
            @endauth
        </nav>
    </header>
    <main>{{ $slot }}</main>
</body>
</html>

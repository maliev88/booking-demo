# План работ

Проект решения: [design.md](design.md). Стек: PHP 8.4, Laravel 13, Livewire 4, PostgreSQL 17, FrankenPHP.

## 1. Docker и каркас

- `Dockerfile`, `docker-compose.yml`, `docker/entrypoint.sh`, `.env.example`.
- Сервисы `app` (порт 8096), `queue`, `postgres`. База для тестов: `booking_test`.
- Готово, когда `http://localhost:8096/up` отвечает 200 после `docker compose up -d --build` на чистой копии.

## 2. Вход по телефону

- `App\Support\Phone::normalize(string): ?string` возвращает `+7XXXXXXXXXX` или `null`.
- `App\Services\PhoneCode::verify(string $phone, string $code): void`, при ошибке `ValidationException` с ключом `code`, после 5 ошибок пауза 60 секунд.
- Компоненты `Register`, `Login`.
- Тесты: форматы телефона, неверный код, блокировка, регистрация существующего номера, вход неизвестного номера.

## 3. Расписание

- `Schedule::slotsFor(CarbonImmutable $date): array` возвращает слоты с числом свободных мест.
- `Schedule::isBookable(CarbonImmutable $startsAt): bool`.
- Компонент `ScheduleSettings`.
- Тесты: границы дня, неполный слот, выходной, прошедшее время, 14 дней, лимит.

## 4. Запись и отмена

- `App\Services\BookingService::book(Schedule, User, string $firstName, string $lastName, CarbonImmutable $startsAt): Booking`.
- `App\Services\BookingService::cancel(Booking, User): void`.
- Компоненты `PublicCalendar`, `MyBookings`.
- Тесты: оба формата, повтор, отмена и повторная бронь, чужая и прошедшая запись, 10 параллельных процессов на последнее место.

## 5. Webhook

- `App\Jobs\SendBookingWebhook`, 5 попыток, паузы 5, 15, 60, 300 секунд, подпись в `X-Signature`.
- `POST /api/webhook-simulator` проверяет подпись и пишет в `webhook_events`, повторная доставка не создаёт дубль.
- Тесты: содержимое и подпись, ошибка 500, неверная подпись, дубль, бронь сохраняется при сбое.

## 6. Проверка и README

- Все тесты, проход в браузере на обычном и мобильном экране, запуск с чистой базой.

## На что смотреть при проверке

1. Двойное нажатие «Записаться» создаёт одну запись.
2. Слот заняли, пока клиент вводил код: понятное сообщение и обновлённый список.
3. Администратор сменил расписание, пока клиент заполнял форму: старый слот не бронируется.
4. Телефон введён как `8 (900) 123-45-67`: находится та же учётная запись, что и для `+79001234567`.
5. Подмена данных в запросе Livewire: номер после проверки кода и чужая запись недоступны.

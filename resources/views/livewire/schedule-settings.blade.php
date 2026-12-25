<div>
    <h1>Моё расписание</h1>

    @if ($schedule)
        <section class="card" x-data="{ copied: false }">
            <h2>Ссылка для клиентов</h2>
            <div class="row">
                <input x-ref="url" readonly value="{{ $schedule->publicUrl() }}" aria-label="Ссылка для клиентов" @focus="$el.select()">
                {{-- Clipboard API работает только по https и на localhost, поэтому есть запасной способ. --}}
                <button type="button" @click="$refs.url.select(); navigator.clipboard ? navigator.clipboard.writeText($refs.url.value) : document.execCommand('copy'); copied = true">
                    <span x-text="copied ? 'Скопировано' : 'Скопировать'">Скопировать</span>
                </button>
            </div>
            <p><a href="{{ $schedule->publicUrl() }}" target="_blank">Открыть календарь</a></p>
        </section>
    @endif

    <form wire:submit="save" class="stack">
        <fieldset>
            <legend>Рабочие дни</legend>
            <div class="chips">
                @foreach (['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'] as $i => $day)
                    <label class="chip"><input type="checkbox" wire:model="workDays" value="{{ $i + 1 }}"><span>{{ $day }}</span></label>
                @endforeach
            </div>
            @error('workDays') <small class="error" role="alert">{{ $message }}</small> @enderror
        </fieldset>

        <div class="row">
            <x-field name="timeFrom" label="С" type="time" />
            <x-field name="timeTo" label="До" type="time" />
        </div>

        <fieldset>
            <legend>Формат записи</legend>
            <div class="chips">
                <label class="chip"><input type="radio" wire:model.live="format" value="individual"><span>Индивидуальный</span></label>
                <label class="chip"><input type="radio" wire:model.live="format" value="group"><span>Групповой</span></label>
            </div>
        </fieldset>

        @if ($format === 'group')
            <x-field name="capacity" label="Максимум участников" type="number" min="2" max="100" />
        @endif

        <p class="muted">Одна запись длится 60 минут, время московское.</p>
        <button wire:loading.attr="disabled">{{ $schedule ? 'Сохранить' : 'Получить ссылку' }}</button>
        @if ($saved) <p class="success" role="status">Расписание сохранено. Отправьте клиентам ссылку вверху страницы.</p> @endif
    </form>

    @if ($schedule)
        <section wire:poll.10s>
            <h2>Предстоящие записи клиентов</h2>
            @forelse ($bookings as $booking)
                <div class="item" wire:key="booking-{{ $booking->id }}">
                    <strong>{{ $booking->starts_at->translatedFormat('j F, D, H:i') }}</strong>
                    <span>{{ $booking->first_name }} {{ $booking->last_name }}, <a href="tel:{{ $booking->phone }}">{{ $booking->phone }}</a></span>
                </div>
            @empty
                <p class="muted">Записей пока нет. Они появятся здесь, когда клиент запишется по вашей ссылке.</p>
            @endforelse
            <p><a href="{{ route('webhooks') }}">Что получила внешняя система</a></p>
        </section>
    @endif
</div>

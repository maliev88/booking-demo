<div>
    <h1>{{ $schedule->owner->publicName() }}</h1>

    @if ($bookedAt)
        <section class="card">
            <h2>Вы записаны</h2>
            <p>{{ \Carbon\CarbonImmutable::parse($bookedAt)->translatedFormat('j F, l, H:i') }}</p>
            <div class="stack">
                <a class="button" href="{{ route('my') }}">Мои записи</a>
                <button type="button" class="secondary" wire:click="bookAnother">Записаться ещё</button>
            </div>
        </section>
    @else
        @error('startsAt') <p class="error" role="alert">{{ $message }}</p> @enderror

        @if ($date === '')
            <p>На ближайшие {{ config('booking.days_ahead') }} дней свободного времени нет.</p>
        @else
            <h2>Дата</h2>
            <div class="days">
                @foreach ($days as $day => $daySlots)
                    @php($carbon = \Carbon\CarbonImmutable::parse($day))
                    <button type="button" wire:key="day-{{ $day }}" wire:click="selectDate('{{ $day }}')"
                        @class(['day', 'active' => $day === $date])
                        aria-pressed="{{ $day === $date ? 'true' : 'false' }}"
                        @disabled(! array_any($daySlots, fn ($slot) => $slot['free'] > 0))>
                        <small>{{ $carbon->translatedFormat('D') }}</small>{{ $carbon->translatedFormat('j M') }}
                    </button>
                @endforeach
            </div>

            <h2>Время</h2>
            <div class="slots">
                @forelse ($times as $slot)
                    @php($value = $slot['startsAt']->format('Y-m-d H:i'))
                    <button type="button" wire:key="slot-{{ $value }}" wire:click="selectSlot('{{ $value }}')"
                        @class(['slot', 'active' => $value === $startsAt])
                        aria-pressed="{{ $value === $startsAt ? 'true' : 'false' }}"
                        @disabled($slot['free'] === 0)>
                        {{ $slot['startsAt']->format('H:i') }}
                        @if ($slot['free'] === 0)
                            <small>занято</small>
                        @elseif ($schedule->format === 'group')
                            <small>мест: {{ $slot['free'] }}</small>
                        @endif
                    </button>
                @empty
                    <p class="muted">На этот день свободного времени нет.</p>
                @endforelse
            </div>
            <p class="muted">Запись длится 60 минут, время московское.</p>
        @endif

        @if ($startsAt !== '')
            {{-- На телефоне форма ниже экрана, поэтому прокручиваю к ней. --}}
            <section class="card" wire:key="booking-form" x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'end' })">
                <h2>Запись на {{ rescue(fn () => \Carbon\CarbonImmutable::parse($startsAt)->translatedFormat('j F, H:i'), '', false) }}</h2>
                @if ($codeSent)
                    <x-code-step :phone="$phone" button="Записаться" />
                @else
                    <form wire:submit="sendCode" wire:key="step-details" class="stack">
                        <x-field name="firstName" label="Имя" autocomplete="given-name" />
                        <x-field name="lastName" label="Фамилия" autocomplete="family-name" />
                        <x-field name="phone" label="Телефон" type="tel" placeholder="+7 900 123-45-67" autocomplete="tel" />
                        <button wire:loading.attr="disabled">Записаться</button>
                    </form>
                @endif
            </section>
        @endif
    @endif
</div>

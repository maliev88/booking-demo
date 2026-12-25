<div>
    <h1>Мои записи</h1>
    <p>Здесь записи, которые вы сделали как клиент.
        @if ($hasSchedule)
            Записи ваших клиентов находятся в разделе <a href="{{ route('schedule') }}">Расписание</a>.
        @endif
    </p>
    @error('booking') <p class="error" role="alert">{{ $message }}</p> @enderror

    @forelse ($upcoming as $booking)
        <div class="item" wire:key="booking-{{ $booking->id }}">
            <div>
                <strong>{{ $booking->starts_at->translatedFormat('j F, D, H:i') }}</strong>
                <span>{{ $booking->schedule->owner->publicName() }}</span>
            </div>
            <button type="button" class="secondary" wire:click="cancel({{ $booking->id }})" wire:confirm="Отменить запись?" wire:loading.attr="disabled">Отменить</button>
        </div>
    @empty
        <p class="muted">Предстоящих записей нет.</p>
    @endforelse

    @if ($past->isNotEmpty())
        <h2>Прошедшие и отменённые</h2>
        @foreach ($past as $booking)
            <div class="item muted" wire:key="booking-{{ $booking->id }}">
                <div>
                    <strong>{{ $booking->starts_at->translatedFormat('j F, D, H:i') }}</strong>
                    <span>{{ $booking->schedule->owner->publicName() }}</span>
                </div>
                <span>{{ $booking->cancelled_at ? 'Отменена' : 'Прошла' }}</span>
            </div>
        @endforeach
    @endif
</div>

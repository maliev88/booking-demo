<div wire:poll.5s>
    <h1>Внешняя система</h1>
    <p>Имитация получателя webhook. Показывает последние 50 событий по вашему расписанию, обновляется сама.</p>
    @forelse ($events as $event)
        <section class="card" wire:key="event-{{ $event->id }}">
            <strong>{{ $event->created_at->format('d.m.Y H:i:s') }}</strong>
            <pre>{{ json_encode($event->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </section>
    @empty
        <p class="muted">Событий пока нет.</p>
    @endforelse
</div>

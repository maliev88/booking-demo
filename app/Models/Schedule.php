<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Schedule extends Model
{
    public const SLOT_MINUTES = 60;

    public const INDIVIDUAL = 'individual';

    public const GROUP = 'group';

    protected $fillable = ['work_days', 'time_from', 'time_to', 'format', 'capacity'];

    protected function casts(): array
    {
        return ['work_days' => 'array', 'capacity' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $schedule) => $schedule->slug ??= Str::lower(Str::random(12)));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function publicUrl(): string
    {
        return route('calendar', $this->slug);
    }

    /** @return array<string, list<array{startsAt: CarbonImmutable, free: int}>> слоты по датам Y-m-d */
    public function availability(): array
    {
        $today = CarbonImmutable::today();
        $lastDay = $today->addDays(config('booking.days_ahead') - 1);
        $taken = $this->activeStarts($today, $lastDay->endOfDay());

        $days = [];
        for ($day = $today; $day <= $lastDay; $day = $day->addDay()) {
            $days[$day->toDateString()] = $this->slotsFor($day, $taken);
        }

        return $days;
    }

    /** @return list<array{startsAt: CarbonImmutable, free: int}> */
    public function slotsFor(CarbonImmutable $date, ?Collection $taken = null): array
    {
        $taken ??= $this->activeStarts($date->startOfDay(), $date->endOfDay());

        return array_values(array_map(
            fn (CarbonImmutable $startsAt) => [
                'startsAt' => $startsAt,
                'free' => max(0, $this->capacity - $taken->filter(
                    fn (CarbonImmutable $other) => abs($other->diffInMinutes($startsAt)) < self::SLOT_MINUTES
                )->count()),
            ],
            array_filter($this->startsOn($date), fn (CarbonImmutable $startsAt) => $startsAt->isFuture()),
        ));
    }

    public function isBookable(CarbonImmutable $startsAt): bool
    {
        return $startsAt->isFuture()
            && $startsAt < CarbonImmutable::today()->addDays(config('booking.days_ahead'))
            && array_any($this->startsOn($startsAt), fn (CarbonImmutable $slot) => $slot->equalTo($startsAt));
    }

    /**
     * Считаю пересечения, а не точное совпадение времени: после смены часов
     * работы старая запись на 10:00 должна занимать и новый слот 9:30.
     */
    public function freePlaces(CarbonImmutable $startsAt): int
    {
        $taken = $this->bookings()->active()
            ->where('starts_at', '>', $startsAt->subMinutes(self::SLOT_MINUTES))
            ->where('starts_at', '<', $startsAt->addMinutes(self::SLOT_MINUTES))
            ->count();

        return max(0, $this->capacity - $taken);
    }

    /** @return list<CarbonImmutable> */
    private function startsOn(CarbonImmutable $date): array
    {
        if (! in_array($date->isoWeekday(), $this->work_days, true)) {
            return [];
        }

        $slots = [];
        $end = $date->setTimeFromTimeString($this->time_to);
        for (
            $start = $date->setTimeFromTimeString($this->time_from);
            $start->addMinutes(self::SLOT_MINUTES) <= $end;
            $start = $start->addMinutes(self::SLOT_MINUTES)
        ) {
            $slots[] = $start;
        }

        return $slots;
    }

    /** @return Collection<int, CarbonImmutable> */
    private function activeStarts(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->bookings()->active()
            ->where('starts_at', '>', $from->subMinutes(self::SLOT_MINUTES))
            ->where('starts_at', '<', $to->addMinutes(self::SLOT_MINUTES))
            ->get(['starts_at'])
            ->map(fn (Booking $booking) => $booking->starts_at)
            ->toBase();
    }
}

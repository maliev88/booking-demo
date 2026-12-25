<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = ['client_id', 'first_name', 'last_name', 'phone', 'starts_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'cancelled_at' => 'immutable_datetime'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    public function canBeCancelled(): bool
    {
        return $this->cancelled_at === null && $this->starts_at->isFuture();
    }
}

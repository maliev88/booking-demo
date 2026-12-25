<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('slug', 32)->unique();
            $table->jsonb('work_days');
            $table->string('time_from', 5);
            $table->string('time_to', 5);
            $table->string('format', 10);
            $table->unsignedSmallInteger('capacity');
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 12);
            $table->timestamp('starts_at');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['schedule_id', 'starts_at']);
            $table->index(['client_id', 'starts_at']);
        });

        // Один клиент держит не больше одной активной записи на слот.
        DB::statement('CREATE UNIQUE INDEX bookings_active_unique ON bookings (schedule_id, client_id, starts_at) WHERE cancelled_at IS NULL');

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->jsonb('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('schedules');
    }
};

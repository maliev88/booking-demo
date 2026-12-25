<?php

use App\Livewire\Login;
use App\Livewire\MyBookings;
use App\Livewire\PublicCalendar;
use App\Livewire\Register;
use App\Livewire\ScheduleSettings;
use App\Livewire\WebhookLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::livewire('/b/{schedule:slug}', PublicCalendar::class)->name('calendar');

Route::middleware('guest')->group(function () {
    Route::livewire('/register', Register::class)->name('register');
    Route::livewire('/login', Login::class)->name('login');
});

Route::middleware('auth')->group(function () {
    Route::livewire('/schedule', ScheduleSettings::class)->name('schedule');
    Route::livewire('/my', MyBookings::class)->name('my');
    Route::livewire('/webhooks', WebhookLog::class)->name('webhooks');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');
});

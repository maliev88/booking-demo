<?php

use App\Http\Controllers\WebhookSimulatorController;
use Illuminate\Support\Facades\Route;

Route::post('/webhook-simulator', WebhookSimulatorController::class);

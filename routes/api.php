<?php

use App\Http\Controllers\CronController;
use Illuminate\Support\Facades\Route;

Route::get('/cron/process-recurring', [CronController::class, 'processRecurring'])
    ->name('cron.process-recurring');

<?php

use App\Http\Controllers\RuleBrokerController;
use Illuminate\Support\Facades\Route;


Route::prefix('')->middleware([])->group(function () {
    Route::post('eval', [RuleBrokerController::class, 'eval']);
});


<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WarikanController;

Route::get('/', [WarikanController::class, 'index']);
Route::post('/', [WarikanController::class, 'calculate']);

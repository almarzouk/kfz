<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->prefix('api/v1/auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy']);
});

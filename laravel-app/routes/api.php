<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\RecommendationController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/books', [BookController::class, 'index']);
    Route::put('/books/{book}/rating', [BookController::class, 'rate']);
    Route::delete('/books/{book}/rating', [BookController::class, 'unrate']);
    Route::get('/recommendations', [RecommendationController::class, 'index']);
});

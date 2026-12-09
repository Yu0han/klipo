<?php

use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::middleware('throttle:media')->group(function () {
    Route::post('/api/info', [MediaController::class, 'info'])->name('media.info');
    Route::post('/api/download', [MediaController::class, 'download'])->name('media.download');
});

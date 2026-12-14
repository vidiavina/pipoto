<?php

use App\Http\Controllers\PhotoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/camera', function () {
    return view('camera', [
        'frames' => config('photobooth.frames'),
    ]);
})->name('camera');

Route::get('/history', [PhotoController::class, 'index'])->name('history');
Route::post('/photos', [PhotoController::class, 'store'])->name('photos.store');
Route::get('/photos/{photo}/download', [PhotoController::class, 'download'])->name('photos.download');
Route::delete('/photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');

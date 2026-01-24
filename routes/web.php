<?php

use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\RedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::livewire('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::livewire('analytics/{urlId}', 'url-analytics')
    ->middleware(['auth', 'verified'])
    ->name('url.analytics');

Route::get('/urls/{url}/qr/download', [QrCodeController::class, 'download'])
    ->middleware(['auth', 'verified'])
    ->name('url.qr.download');

require __DIR__.'/settings.php';

// Short URL redirect route - MUST be last to avoid conflicts
Route::get('/{shortCode}', [RedirectController::class, 'redirect'])
    ->where('shortCode', '[a-zA-Z0-9]{6}')
    ->name('redirect');

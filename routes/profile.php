<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('profil')->name('profile.')->group(/**
 * Register self-service routes under the enclosing role group.
 *
 * @return void
 */ function (): void {
    Route::get('/', [ProfileController::class, 'show'])->name('show');
    Route::patch('/kontak', [ProfileController::class, 'updateContact'])->name('contact');
    Route::post('/foto', [ProfileController::class, 'uploadPhoto'])->name('photo.upload');
    Route::delete('/foto', [ProfileController::class, 'deletePhoto'])->name('photo.delete');
    Route::get('/foto', [ProfileController::class, 'downloadPhoto'])->name('photo.download');
    Route::put('/kata-sandi', [ProfileController::class, 'changePassword'])->middleware('throttle:profile-password')->name('password');
});

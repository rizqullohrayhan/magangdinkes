<?php

use App\Http\Controllers\EmailChangeController as Email;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/ubah-email/{change}/{action}', [Email::class, 'link'])
    ->whereNumber('change')->whereIn('action', ['confirm', 'cancel', 'revert'])->middleware('throttle:30,1')->name('email.link');
Route::middleware('auth')->group(function () {
    Route::post('/profil/email', [Email::class, 'store'])->middleware('throttle:email-change')->name('email.store');
    Route::post('/profil/email/{change}/{operation}', [Email::class, 'pending'])->whereIn('operation', ['cancel', 'resend'])
        ->middleware('throttle:email-pending')->name('email.pending');
    Route::middleware('role:hr_admin')->prefix('sdmk/akun/email')->name('hr.email.')->group(function () {
        Route::get('/', [Email::class, 'history'])->name('history');
        Route::get('/cari', [Email::class, 'lookup'])->middleware('throttle:60,1')->name('lookup');
        Route::post('/{account}', [Email::class, 'store'])->middleware('throttle:email-change')->name('store');
    });
});

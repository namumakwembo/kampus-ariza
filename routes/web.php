<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/bildirimler');

Route::middleware('guest')->group(function (): void {
    Route::get('/giris', [SessionController::class, 'create'])->name('login');
    Route::post('/giris', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/kayit', [RegistrationController::class, 'create'])->name('register');
    Route::post('/kayit', [RegistrationController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/cikis', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/hesap/ayarlar', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('/hesap/ayarlar', [AccountController::class, 'update'])->middleware('throttle:8,1')->name('account.update');
    Route::post('/hesap/e-posta/dogrulama', [AccountController::class, 'sendVerification'])
        ->middleware('throttle:3,1')->name('verification.send');
    Route::get('/hesap/e-posta/dogrula/{id}/{hash}', [AccountController::class, 'verify'])
        ->middleware(['signed', 'throttle:8,1'])->name('verification.verify');

    Route::get('/bildirimler', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/bildirimler/yeni', [ReportController::class, 'create'])->name('reports.create');
    Route::get('/bildirimler/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/bildirimler/{report}/duzenle', [ReportController::class, 'edit'])->name('reports.edit');
    Route::get('/bildirimler/{report}/fotograf', [ReportController::class, 'photo'])->name('reports.photo');
    Route::delete('/bildirimler/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');
});

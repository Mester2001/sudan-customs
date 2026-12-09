<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrokerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeclarationController;
use App\Http\Controllers\HsCodeController;
use App\Http\Controllers\ImporterController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('hs-codes', HsCodeController::class)->except('show');
    Route::resource('importers', ImporterController::class)->except('show');
    Route::resource('brokers', BrokerController::class)->except('show');
    Route::resource('declarations', DeclarationController::class);

    Route::prefix('declarations/{declaration}')->name('declarations.')->group(function () {
        Route::post('submit', [DeclarationController::class, 'submit'])->name('submit');
        Route::post('assess', [DeclarationController::class, 'assess'])->name('assess');
        Route::post('reject', [DeclarationController::class, 'reject'])->name('reject');
        Route::post('return', [DeclarationController::class, 'returnToDraft'])->name('return');
        Route::post('release', [DeclarationController::class, 'release'])->name('release');
    });

    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('invoices.payments.store');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
});

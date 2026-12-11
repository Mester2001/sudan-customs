<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrokerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeclarationController;
use App\Http\Controllers\HsCodeController;
use App\Http\Controllers\ImporterController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    // التسجيل الذاتي: ينشئ حساب "مدخل بيانات" غير مفعّل حتى يفعّله المدير
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // متاح لكل المستخدمين المفعّلين (المدير ومدخل البيانات)
    Route::get('hs-codes', [HsCodeController::class, 'index'])->name('hs-codes.index');
    Route::resource('importers', ImporterController::class)->except('show');
    Route::resource('brokers', BrokerController::class)->except('show');
    Route::resource('declarations', DeclarationController::class);
    Route::post('declarations/{declaration}/submit', [DeclarationController::class, 'submit'])->name('declarations.submit');

    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');

    // للمدير فقط
    Route::middleware('can:admin')->group(function () {
        Route::resource('hs-codes', HsCodeController::class)->except(['index', 'show']);

        Route::prefix('declarations/{declaration}')->name('declarations.')->group(function () {
            Route::post('assess', [DeclarationController::class, 'assess'])->name('assess');
            Route::post('reject', [DeclarationController::class, 'reject'])->name('reject');
            Route::post('return', [DeclarationController::class, 'returnToDraft'])->name('return');
            Route::post('release', [DeclarationController::class, 'release'])->name('release');
        });

        Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('invoices.payments.store');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);
    });
});

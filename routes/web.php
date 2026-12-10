<?php

use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\StaffAuthController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\CourtController;
use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Staff\BookingController as StaffBookingController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\PaymentController as StaffPaymentController;
use App\Http\Controllers\Staff\ReportController as StaffReportController;
use App\Http\Controllers\Staff\TransactionController as StaffTransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $courts = \Illuminate\Support\Facades\Schema::hasTable('courts')
        ? \App\Models\Court::query()->where('status', \App\Models\Court::STATUS_ACTIVE)->get()
        : collect();

    return view('welcome', [
        'courts' => $courts,
    ]);
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [CustomerAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [CustomerAuthController::class, 'register'])->name('register.store');

    Route::get('/login', [CustomerAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->name('login.attempt');
    Route::post('/staff/login', [StaffAuthController::class, 'login'])->name('staff.login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');

    Route::middleware('role:admin,cashier')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');

        Route::get('/bookings', [StaffBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/schedule', [StaffBookingController::class, 'schedule'])->name('bookings.schedule');
        Route::get('/bookings/{booking}', [StaffBookingController::class, 'show'])
            ->whereNumber('booking')
            ->name('bookings.show');

        Route::post('/bookings/{booking}/confirm', [StaffBookingController::class, 'confirm'])
            ->whereNumber('booking')
            ->name('bookings.confirm');
        Route::post('/bookings/{booking}/reject', [StaffBookingController::class, 'reject'])
            ->whereNumber('booking')
            ->name('bookings.reject');
        Route::post('/bookings/{booking}/cancel-approve', [StaffBookingController::class, 'approveCancellation'])
            ->whereNumber('booking')
            ->name('bookings.cancel-approve');
        Route::post('/bookings/{booking}/cancel-reject', [StaffBookingController::class, 'rejectCancellation'])
            ->whereNumber('booking')
            ->name('bookings.cancel-reject');

        Route::get('/payments', [StaffPaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/cash', [StaffPaymentController::class, 'storeCash'])->name('payments.cash.store');
        Route::get('/payments/{payment}', [StaffPaymentController::class, 'show'])
            ->whereNumber('payment')
            ->name('payments.show');
        Route::post('/payments/{payment}/verify', [StaffPaymentController::class, 'verify'])
            ->whereNumber('payment')
            ->name('payments.verify');
        Route::post('/payments/{payment}/reject', [StaffPaymentController::class, 'reject'])
            ->whereNumber('payment')
            ->name('payments.reject');
        Route::post('/payments/{payment}/confirm-cash', [StaffPaymentController::class, 'confirmCash'])
            ->whereNumber('payment')
            ->name('payments.cash.confirm');
        Route::get('/payments/{payment}/proof', [StaffBookingController::class, 'showPaymentProof'])
            ->whereNumber('payment')
            ->name('payments.proof');

        Route::get('/transactions', [StaffTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{payment}', [StaffTransactionController::class, 'show'])
            ->whereNumber('payment')
            ->name('transactions.show');

        Route::get('/reports/bookings', [StaffReportController::class, 'bookings'])->name('reports.bookings');
        Route::get('/reports/payments', [StaffReportController::class, 'payments'])->name('reports.payments');
        Route::get('/reports/revenue', [StaffReportController::class, 'revenue'])->name('reports.revenue');
    });

    Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/courts', [CourtController::class, 'index'])->name('courts.index');
        Route::get('/courts/{court}', [CourtController::class, 'show'])->name('courts.show');
        // Booking Lapangan
        Route::get('/bookings', [BookingController::class, 'index'])
            ->name('bookings.index');

        Route::get('/bookings/create/{court?}', [BookingController::class, 'create'])
            ->whereNumber('court')
            ->name('bookings.create');

        Route::get('/bookings/availability', [BookingController::class, 'availability'])
            ->name('bookings.availability');

        Route::post('/bookings', [BookingController::class, 'store'])
            ->name('bookings.store');

        Route::get('/bookings/{booking}', [BookingController::class, 'show'])
            ->whereNumber('booking')
            ->name('bookings.show');

        Route::post('/bookings/{booking}/cancel-request', [BookingController::class, 'requestCancellation'])
            ->whereNumber('booking')
            ->name('bookings.cancel-request');

        Route::post('/bookings/{booking}/payments', [PaymentController::class, 'store'])
            ->whereNumber('booking')
            ->name('bookings.payments.store');

        Route::get('/payments/{payment}/proof', [PaymentController::class, 'showProof'])
            ->whereNumber('payment')
            ->name('payments.proof');
    });
});

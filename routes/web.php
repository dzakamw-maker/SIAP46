<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CashierController;

Route::middleware('auth')->group(function () {
    // Admin Routes
    Route::prefix('admin')->middleware('role:Admin')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::get('/transactions', [AdminController::class, 'transactions'])->name('admin.transactions');
        Route::get('/transactions/export/{format}', [AdminController::class, 'exportTransactions'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.transactions.export');
        Route::delete('/transactions/{transaction}', [AdminController::class, 'destroyTransaction'])->name('admin.transactions.destroy');
        Route::get('/finance', [AdminController::class, 'finance'])->name('admin.finance');
        Route::get('/finance/export/{format}', [AdminController::class, 'exportFinance'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.finance.export');
        Route::post('/mutations', [AdminController::class, 'storeMutation'])->name('admin.mutations.store');
        Route::delete('/mutations/{balanceMutation}', [AdminController::class, 'destroyMutation'])->name('admin.mutations.destroy');
        Route::get('/stamps', [AdminController::class, 'stamps'])->name('admin.stamps');
        Route::get('/stamps/export/{format}', [AdminController::class, 'exportStamps'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.stamps.export');
        Route::get('/attendance', [AdminController::class, 'attendance'])->name('admin.attendance');
        Route::get('/attendance/export/{format}', [AdminController::class, 'exportAttendance'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.attendance.export');
        Route::put('/attendance/{attendance}', [AdminController::class, 'updateAttendance'])->name('admin.attendance.update');
        Route::post('/settings/max-cashiers', [AdminController::class, 'updateCashierQuota'])->name('admin.settings.max-cashiers');
        Route::get('/eod', [AdminController::class, 'eod'])->name('admin.eod');
        Route::get('/eod/{dailyRecap}/detail', [AdminController::class, 'eodDetail'])->name('admin.eod.detail');
        Route::get('/eod/export/{format}', [AdminController::class, 'exportEod'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.eod.export');
        Route::post('/eod/{dailyRecap}/verify', [AdminController::class, 'verifyEod'])->name('admin.eod.verify');
        Route::post('/settings/stamp-prices', [AdminController::class, 'updateStampSettings'])->name('admin.settings.stamp-prices');
        Route::get('/services', [AdminController::class, 'services'])->name('admin.services');
        Route::post('/services', [AdminController::class, 'storeService'])->name('admin.services.store');
        Route::put('/services/{transactionType}', [AdminController::class, 'updateService'])->name('admin.services.update');
        Route::delete('/services/{transactionType}', [AdminController::class, 'destroyService'])->name('admin.services.destroy');
        Route::get('/customers', [AdminController::class, 'customers'])->name('admin.customers');
        Route::put('/customers/{customer}', [AdminController::class, 'updateCustomer'])->name('admin.customers.update');
        Route::delete('/customers/{customer}', [AdminController::class, 'destroyCustomer'])->name('admin.customers.destroy');
        Route::get('/users/create', [AdminController::class, 'createUser'])->name('admin.users.create');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('admin.users.store');
        Route::get('/users/template', [AdminController::class, 'downloadUserTemplate'])->name('admin.users.template');
        Route::post('/users/import', [AdminController::class, 'importUsers'])->name('admin.users.import');
        Route::get('/users/cashiers', [AdminController::class, 'cashierOptions'])->name('admin.users.cashiers');
        Route::post('/users/activate-cashiers', [AdminController::class, 'activateCashiers'])->name('admin.users.activate-cashiers');
        Route::post('/users/deactivate-all-cashiers', [AdminController::class, 'deactivateAllCashiers'])->name('admin.users.deactivate-all-cashiers');
        Route::delete('/users/delete-all-cashiers', [AdminController::class, 'deleteAllCashiers'])->name('admin.users.delete-all-cashiers');
        Route::patch('/users/{user}/toggle-status', [AdminController::class, 'toggleUserStatus'])->name('admin.users.toggle-status');
        Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('admin.users.edit');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('admin.users.update');
        Route::match(['put', 'patch'], '/users/{user}/edit', [AdminController::class, 'updateUser']);
        Route::get('/users/{user}/delete', [AdminController::class, 'deleteUser'])->name('admin.users.delete');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('admin.users.destroy');
        Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
        Route::get('/password', [AdminController::class, 'showPasswordForm'])->name('admin.password');
        Route::put('/password', [AdminController::class, 'updatePassword'])->name('admin.password.update');
    });

    // Cashier Routes
    Route::prefix('kasir')->middleware('role:Kasir')->group(function () {
        Route::get('/', [CashierController::class, 'dashboard'])->name('kasir.dashboard');
        Route::get('/transactions', [CashierController::class, 'transactions'])->name('kasir.transactions');
        Route::post('/transactions', [CashierController::class, 'storeTransaction'])->name('kasir.transactions.store');
        Route::get('/transactions/{transaction}/receipt', [CashierController::class, 'downloadReceipt'])->name('kasir.transactions.receipt');
        Route::get('/customers/search', [CashierController::class, 'searchCustomers'])->name('kasir.customers.search');
        Route::get('/customers/check-default', [CashierController::class, 'checkCustomerDefault'])->name('kasir.customers.check-default');
        Route::get('/stamps', [CashierController::class, 'stamps'])->name('kasir.stamps');
        Route::post('/stamps', [CashierController::class, 'storeStamp'])->name('kasir.stamps.store');
        Route::post('/opening-balance', [CashierController::class, 'storeOpeningBalance'])->name('kasir.opening-balance.store');
        Route::post('/mutations', [CashierController::class, 'storeMutation'])->name('kasir.mutations.store');
        Route::post('/attendance', [CashierController::class, 'storeAttendance'])->name('kasir.attendance.store');
        Route::post('/attendance/checkout', [CashierController::class, 'checkoutAttendance'])->name('kasir.attendance.checkout');
        Route::get('/eod', [CashierController::class, 'eod'])->name('kasir.eod');
        Route::post('/eod', [CashierController::class, 'storeEod'])->name('kasir.eod.store');
        Route::get('/password', [CashierController::class, 'showPasswordForm'])->name('kasir.password');
        Route::put('/password', [CashierController::class, 'updatePassword'])->name('kasir.password.update');
    });
});

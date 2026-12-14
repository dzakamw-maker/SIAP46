<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PasswordController;
use Illuminate\Support\Facades\Route;

// Halaman utama dan autentikasi (login/logout)
Route::get('/', [HomeController::class, 'index'])->name('home');

// Rute form & proses login (hanya untuk tamu/guest) dan logout (harus sudah login)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EodController as AdminEodController;
use App\Http\Controllers\Admin\FinanceController as AdminFinanceController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\StampController as AdminStampController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Cashier\AttendanceController as CashierAttendanceController;
use App\Http\Controllers\Cashier\CustomerController as CashierCustomerController;
use App\Http\Controllers\Cashier\DashboardController as CashierDashboardController;
use App\Http\Controllers\Cashier\EodController as CashierEodController;
use App\Http\Controllers\Cashier\MutationController as CashierMutationController;
use App\Http\Controllers\Cashier\StampController as CashierStampController;
use App\Http\Controllers\Cashier\TransactionController as CashierTransactionController;

// Rute yang hanya dapat diakses setelah pengguna login
Route::middleware('auth')->group(function () {
    // Admin Routes
    Route::prefix('admin')->middleware('role:Admin')->group(function () {
        // Dashboard, riwayat transaksi, dan laporan keuangan Admin
        Route::get('/', [AdminDashboardController::class, 'dashboard'])->name('admin.dashboard');
        Route::get('/transactions', [AdminTransactionController::class, 'transactions'])->name('admin.transactions');
        Route::get('/transactions/export/{format}', [AdminTransactionController::class, 'exportTransactions'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.transactions.export');
        Route::delete('/transactions/{transaction}', [AdminTransactionController::class, 'destroyTransaction'])->name('admin.transactions.destroy');

        // Rute laporan keuangan serta pencatatan/penghapusan mutasi modal
        Route::get('/finance', [AdminFinanceController::class, 'finance'])->name('admin.finance');
        Route::get('/finance/export/{format}', [AdminFinanceController::class, 'exportFinance'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.finance.export');
        Route::post('/mutations', [AdminFinanceController::class, 'storeMutation'])->name('admin.mutations.store');
        Route::delete('/mutations/{balanceMutation}', [AdminFinanceController::class, 'destroyMutation'])->name('admin.mutations.destroy');

        // Manajemen stok materai dan presensi kasir
        Route::get('/stamps', [AdminStampController::class, 'stamps'])->name('admin.stamps');
        Route::get('/stamps/export/{format}', [AdminStampController::class, 'exportStamps'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.stamps.export');
        Route::get('/attendance', [AdminAttendanceController::class, 'attendance'])->name('admin.attendance');
        Route::get('/attendance/export/{format}', [AdminAttendanceController::class, 'exportAttendance'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.attendance.export');
        Route::put('/attendance/{attendance}', [AdminAttendanceController::class, 'updateAttendance'])->name('admin.attendance.update');
        Route::post('/settings/max-cashiers', [AdminAttendanceController::class, 'updateCashierQuota'])->name('admin.settings.max-cashiers');

        // Rekapitulasi harian (EOD) dan pengaturan tarif materai
        Route::get('/eod', [AdminEodController::class, 'eod'])->name('admin.eod');
        Route::get('/eod/{dailyRecap}/detail', [AdminEodController::class, 'eodDetail'])->name('admin.eod.detail');
        Route::get('/eod/export/{format}', [AdminEodController::class, 'exportEod'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.eod.export');
        Route::post('/eod/{dailyRecap}/verify', [AdminEodController::class, 'verifyEod'])->name('admin.eod.verify');
        Route::post('/eod/{dailyRecap}/verify-opening', [AdminEodController::class, 'verifyOpening'])->name('admin.eod.verify-opening');
        Route::post('/settings/stamp-prices', [AdminStampController::class, 'updateStampSettings'])->name('admin.settings.stamp-prices');

        // Pengelolaan layanan transaksi, data nasabah, dan akun pengguna
        Route::get('/services', [AdminServiceController::class, 'services'])->name('admin.services');
        Route::get('/services/export/{format}', [AdminServiceController::class, 'exportServices'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.services.export');
        Route::post('/services', [AdminServiceController::class, 'storeService'])->name('admin.services.store');
        Route::put('/services/{transactionType}', [AdminServiceController::class, 'updateService'])->name('admin.services.update');
        Route::delete('/services/{transactionType}', [AdminServiceController::class, 'destroyService'])->name('admin.services.destroy');

        // Rute pengelolaan data nasabah
        Route::get('/customers', [AdminCustomerController::class, 'customers'])->name('admin.customers');
        Route::get('/customers/export/{format}', [AdminCustomerController::class, 'exportCustomers'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.customers.export');
        Route::put('/customers/{customer}', [AdminCustomerController::class, 'updateCustomer'])->name('admin.customers.update');
        Route::delete('/customers/{customer}', [AdminCustomerController::class, 'destroyCustomer'])->name('admin.customers.destroy');

        // Rute manajemen akun pengguna, impor Excel, dan ubah status kasir
        Route::get('/users/export/{format}', [AdminUserController::class, 'exportUsers'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('admin.users.export');
        Route::get('/users/create', [AdminUserController::class, 'createUser'])->name('admin.users.create');
        Route::post('/users', [AdminUserController::class, 'storeUser'])->name('admin.users.store');
        Route::get('/users/template', [AdminUserController::class, 'downloadUserTemplate'])->name('admin.users.template');
        Route::post('/users/import', [AdminUserController::class, 'importUsers'])->name('admin.users.import');
        Route::get('/users/cashiers', [AdminUserController::class, 'cashierOptions'])->name('admin.users.cashiers');
        Route::post('/users/activate-cashiers', [AdminUserController::class, 'activateCashiers'])->name('admin.users.activate-cashiers');
        Route::post('/users/deactivate-all-cashiers', [AdminUserController::class, 'deactivateAllCashiers'])->name('admin.users.deactivate-all-cashiers');
        Route::delete('/users/delete-all-cashiers', [AdminUserController::class, 'deleteAllCashiers'])->name('admin.users.delete-all-cashiers');
        Route::patch('/users/{user}/toggle-status', [AdminUserController::class, 'toggleUserStatus'])->name('admin.users.toggle-status');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'editUser'])->name('admin.users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'updateUser'])->name('admin.users.update');
        Route::get('/users/{user}/delete', [AdminUserController::class, 'deleteUser'])->name('admin.users.delete');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroyUser'])->name('admin.users.destroy');
        Route::get('/users', [AdminUserController::class, 'users'])->name('admin.users');

        // Rute ubah password akun Admin
        Route::get('/password', [PasswordController::class, 'showPasswordForm'])->name('admin.password');
        Route::put('/password', [PasswordController::class, 'updatePassword'])->name('admin.password.update');
    });

    // Cashier Routes
    Route::prefix('kasir')->middleware('role:Kasir')->group(function () {
        // Dashboard kasir, pencatatan transaksi, dan pencarian nasabah
        Route::get('/', [CashierDashboardController::class, 'dashboard'])->name('kasir.dashboard');
        Route::get('/transactions', [CashierTransactionController::class, 'transactions'])->name('kasir.transactions');
        Route::get('/transactions/export/{format}', [CashierTransactionController::class, 'exportTransactions'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('kasir.transactions.export');
        Route::post('/transactions', [CashierTransactionController::class, 'storeTransaction'])->name('kasir.transactions.store');
        Route::get('/transactions/{transaction}/receipt', [CashierTransactionController::class, 'downloadReceipt'])->name('kasir.transactions.receipt');

        // Rute pencarian nasabah (autocomplete) dan cek identitas default
        Route::get('/customers/search', [CashierCustomerController::class, 'searchCustomers'])->name('kasir.customers.search');
        Route::get('/customers/check-default', [CashierCustomerController::class, 'checkCustomerDefault'])->name('kasir.customers.check-default');

        // Pengelolaan stok materai, saldo awal, mutasi modal, presensi, EOD, dan ubah password
        Route::get('/stamps', [CashierStampController::class, 'stamps'])->name('kasir.stamps');
        Route::post('/stamps', [CashierStampController::class, 'storeStamp'])->name('kasir.stamps.store');
        Route::post('/opening-balance', [CashierDashboardController::class, 'storeOpeningBalance'])->name('kasir.opening-balance.store');
        Route::post('/mutations', [CashierMutationController::class, 'storeMutation'])->name('kasir.mutations.store');

        // Rute presensi masuk/pulang dan laporan tutup buku harian (EOD) kasir
        Route::post('/attendance', [CashierAttendanceController::class, 'storeAttendance'])->name('kasir.attendance.store');
        Route::post('/attendance/checkout', [CashierAttendanceController::class, 'checkoutAttendance'])->name('kasir.attendance.checkout');
        Route::get('/eod', [CashierEodController::class, 'eod'])->name('kasir.eod');
        Route::post('/eod', [CashierEodController::class, 'storeEod'])->name('kasir.eod.store');

        // Rute ubah password akun Kasir
        Route::get('/password', [PasswordController::class, 'showPasswordForm'])->name('kasir.password');
        Route::put('/password', [PasswordController::class, 'updatePassword'])->name('kasir.password.update');
    });
});

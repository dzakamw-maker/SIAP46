<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Cashier\DashboardController as CashierDashboardController;
use App\Models\Setting;
use App\Models\TransactionType;
use App\Services\FinanceReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Menampilkan halaman root SIAP46:
     * - Jika user sudah login sebagai Admin: tampilkan Dashboard Admin langsung di URL '/'
     * - Jika user sudah login sebagai Kasir: tampilkan Dashboard Kasir langsung di URL '/'
     * - Jika guest (belum login): tampilkan Landing Page Beranda Publik
     */
    public function index(
        Request $request,
        FinanceReportService $financeReport,
        AdminDashboardController $adminDashboard,
        CashierDashboardController $cashierDashboard,
    ): View {
        if (auth()->check()) {
            $roleName = auth()->user()->role?->name;
            if ($roleName === 'Admin') {
                return $adminDashboard->dashboard($request, $financeReport);
            }

            if ($roleName === 'Kasir') {
                return $cashierDashboard->dashboard();
            }

            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk halaman ini.');
        }

        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $transactionTypes = TransactionType::where('is_active', true)->orderBy('id')->get();

        return view('home', compact('stampSellingPrice', 'transactionTypes'));
    }
}

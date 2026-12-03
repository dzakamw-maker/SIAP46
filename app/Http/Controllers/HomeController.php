<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\TransactionType;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Menampilkan halaman root SIAP46:
     * - Jika user sudah login sebagai Admin: tampilkan Dashboard Admin langsung di URL '/'
     * - Jika user sudah login sebagai Kasir: tampilkan Dashboard Kasir langsung di URL '/'
     * - Jika guest (belum login): tampilkan Landing Page Beranda Publik
     */
    public function index(AdminController $adminController, CashierController $cashierController): View
    {
        if (auth()->check()) {
            $roleName = auth()->user()->role?->name;
            if ($roleName === 'Admin') {
                return $adminController->dashboard();
            }

            if ($roleName === 'Kasir') {
                return $cashierController->dashboard();
            }

            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk halaman ini.');
        }

        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $transactionTypes = TransactionType::where('is_active', true)->orderBy('id')->get();

        return view('home', compact('stampSellingPrice', 'transactionTypes'));
    }
}

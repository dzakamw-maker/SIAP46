<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Services\FinanceReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

/**
 * Controller dashboard Admin untuk ringkasan metrik harian, tren 14 hari, dan transaksi terbaru.
 */
class DashboardController extends Controller
{
    /**
     * Tampilkan dashboard Admin atau sediakan data transaksi terbaru untuk DataTables AJAX.
     */
    public function dashboard(Request $request, FinanceReportService $financeReport): View|JsonResponse
    {
        // Layani tabel 5 transaksi terbaru untuk widget DataTables di dashboard Admin
        if ($request->ajax()) {
            $query = Transaction::with(['customer', 'transactionType'])
                ->latest('id')
                ->limit(5);

            return DataTables::eloquent($query)
                ->addColumn('customer_name', static fn (Transaction $trx): string => e($trx->customer?->customer_name ?? $trx->customer?->customer_identifier ?? '-'))
                ->addColumn('type_badge', static function (Transaction $trx): string {
                    $typeCode = strtolower($trx->transactionType?->code ?? '');
                    $badgeClass = match (true) {
                        str_contains($typeCode, 'setor') => 'bg-blue-100 text-blue-800 dark:bg-blue-500/15 dark:text-blue-300',
                        str_contains($typeCode, 'tarik') => 'bg-purple-100 text-purple-800 dark:bg-purple-500/15 dark:text-purple-300',
                        str_contains($typeCode, 'materai') => 'bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-300',
                        str_contains($typeCode, 'pln') => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-500/15 dark:text-yellow-300',
                        str_contains($typeCode, 'dana') || str_contains($typeCode, 'gopay') || str_contains($typeCode, 'ovo') || str_contains($typeCode, 'shopee') => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
                        default => 'bg-ws-muted text-stone-800 dark:bg-ws-dark-muted dark:text-stone-200',
                    };
                    $name = e($trx->transactionType?->name ?? 'Transaksi');

                    return '<span class="'.$badgeClass.' text-xs px-2.5 py-0.5 rounded font-medium">'.$name.'</span>';
                })
                ->addColumn('formatted_amount', static fn (Transaction $trx): string => 'Rp '.number_format((float) $trx->amount, 0, ',', '.'))
                ->addColumn('status_label', static fn (): string => '<span class="text-green-600 dark:text-emerald-400 font-medium">Selesai</span>')
                ->rawColumns(['type_badge', 'status_label'])
                ->toJson();
        }

        // Hitung ringkasan transaksi, profit bersih, dan stok materai hari ini
        $today = today();
        $todayStr = $today->toDateString();

        $todayTransactionsCount = Transaction::whereDate('transaction_date', $today)->count();
        $todayTotalNominal = (float) Transaction::whereDate('transaction_date', $today)->sum('total_payment');
        $todaySummary = $financeReport->summarizePeriod($todayStr, $todayStr);
        $todayAdminFee = $todaySummary['total_admin_fee'];
        $todayAgentFee = $todaySummary['total_agent_fee'];
        $todayMateraiProfit = $todaySummary['materai_profit'];
        $todayNetProfit = $todaySummary['net_profit'];
        $currentStampStock = (int) (StampDutyRecord::latest('id')->value('remaining_stock') ?? 0);

        // Gunakan saldo BNI fisik yang sudah ditutup jika EOD selesai, atau saldo sistem berjalan jika loket masih buka
        $todayRecap = DailyRecap::with(['openedBy', 'openingVerifiedBy', 'verifiedBy'])->whereDate('recap_date', $today)->first();
        $latestBniRecap = DailyRecap::latest('recap_date')->first();
        if ($todayRecap && $todayRecap->opening_bni_balance !== null) {
            $liveBalances = DailyRecap::calculateSystemBalancesForDate($today, $todayRecap);
            $latestBniBalance = $todayRecap->is_closed
                ? (float) ($todayRecap->bni_balance_remaining ?? $liveBalances['system_bni_balance'])
                : $liveBalances['system_bni_balance'];
        } else {
            $latestBniBalance = (float) ($latestBniRecap?->bni_balance_remaining ?? 0);
        }

        // Ambil kuota kasir aktif, daftar presensi hari ini, tren 14 hari, dan layanan teratas
        $maxCashiersCount = max(1, Setting::getInt(Setting::MAX_DAILY_CASHIERS, 3));
        $totalCashiersCount = $maxCashiersCount;
        $presentCashiersCount = StaffAttendance::whereDate('attendance_date', $today)
            ->whereNull('checked_out_at')
            ->distinct('user_id')
            ->count('user_id');

        $todayAttendances = StaffAttendance::with('user')
            ->whereDate('attendance_date', $today)
            ->latest('id')
            ->limit(5)
            ->get();

        $openerAttendance = $todayRecap?->opened_by
            ? StaffAttendance::whereDate('attendance_date', $today)
                ->where('user_id', $todayRecap->opened_by)
                ->first()
            : null;

        $trendDays = $financeReport->dailyTrend(14, $today);
        $topServices = $financeReport->topServices($today->copy()->subDays(29)->toDateString(), $todayStr, 5);

        // Kirim seluruh metrik ringkasan dan data grafik ke tampilan dashboard Admin
        return view('admin.dashboard', compact(
            'todayTransactionsCount',
            'todayTotalNominal',
            'todayAdminFee',
            'todayAgentFee',
            'todayMateraiProfit',
            'todayNetProfit',
            'currentStampStock',
            'todayRecap',
            'latestBniBalance',
            'maxCashiersCount',
            'totalCashiersCount',
            'presentCashiersCount',
            'todayAttendances',
            'openerAttendance',
            'trendDays',
            'topServices'
        ));
    }
}

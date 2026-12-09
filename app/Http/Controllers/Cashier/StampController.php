<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Models\StampDutyRecord;
use App\Services\CashierShiftService;
use App\Services\StampStockService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller pengelolaan stok dan restock materai dari sisi kasir.
 */
class StampController extends Controller
{
    public function __construct(
        private readonly CashierShiftService $shiftService,
        private readonly StampStockService $stampStock,
    ) {}

    /**
     * Tampilkan halaman stok materai terkini dan riwayat restock terakhir.
     */
    public function stamps(): View
    {
        // Rekonsiliasi anomali stok lalu ambil sisa stok, harga modal, dan 10 riwayat restock terakhir
        $this->stampStock->reconcileIfNeeded();

        $stampsStock = StampDutyRecord::latest('id')->value('remaining_stock') ?? 0;
        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $recentRestocks = StampDutyRecord::with('cashier')
            ->where('quantity_purchased', '>', 0)
            ->latest('id')
            ->take(10)
            ->get();

        $hasActiveShift = $this->shiftService->hasActiveShiftToday();
        $isTodayEodVerified = DailyRecap::isLockedForDate(today());

        return view('cashier.stamps', compact('stampsStock', 'recentRestocks', 'stampCostPrice', 'hasActiveShift', 'isTodayEodVerified'));
    }

    /**
     * Catat penambahan stok (restock) materai dan tandai EOD perlu diperbarui jika diperlukan.
     */
    public function storeStamp(Request $request): RedirectResponse
    {
        if ($blocked = $this->shiftService->guardActiveShift('quantity_purchased')) {
            return $blocked->withInput();
        }

        $validated = $request->validate([
            'record_date' => ['required', 'date'],
            'quantity_purchased' => ['required', 'integer', 'min:1'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'record_date.required' => 'Tanggal restock wajib diisi.',
            'record_date.date' => 'Format tanggal tidak valid.',
            'quantity_purchased.required' => 'Jumlah materai wajib diisi.',
            'quantity_purchased.integer' => 'Jumlah materai harus berupa bilangan bulat.',
            'quantity_purchased.min' => 'Jumlah materai minimal 1 pcs.',
            'amount.numeric' => 'Total harga beli harus berupa angka.',
            'amount.min' => 'Total harga beli tidak boleh bernilai negatif.',
            'notes.max' => 'Catatan maksimal 255 karakter.',
        ]);

        // Tolak restock jika tanggal yang dipilih sudah diverifikasi dan dikunci oleh Guru
        $recordDate = Carbon::parse($validated['record_date']);
        if (DailyRecap::isLockedForDate($recordDate)) {
            return back()->withErrors([
                'record_date' => 'Laporan EOD untuk tanggal '.$recordDate->format('d/m/Y').' sudah diverifikasi Guru. Restock materai tidak dapat dicatat pada tanggal tersebut.',
            ])->withInput();
        }

        // Tambahkan jumlah beli ke stok terakhir dan tandai EOD perlu diperbarui jika diperlukan
        $latestRecord = StampDutyRecord::latest('id')->first();
        $currentStock = $latestRecord ? (int) $latestRecord->remaining_stock : 0;
        $quantityPurchased = (int) $validated['quantity_purchased'];
        // Hitung total harga beli otomatis dari harga modal jika kolom amount dikosongkan
        $unitCost = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $amount = isset($validated['amount'])
            ? (float) $validated['amount']
            : (float) ($quantityPurchased * $unitCost);
        $newStock = $currentStock + $quantityPurchased;

        StampDutyRecord::create([
            'record_date' => $validated['record_date'],
            'quantity_sold' => 0,
            'quantity_purchased' => $quantityPurchased,
            'remaining_stock' => $newStock,
            'amount' => $amount,
            'cashier_id' => auth()->id(),
            'notes' => $validated['notes'] ?? 'Restock Materai',
        ]);

        DailyRecap::markNeedsEodUpdateForDate(Carbon::parse($validated['record_date']), [
            'action' => 'stamp_restocked',
            'title' => 'Restock Materai +'.$quantityPurchased.' pcs',
            'detail' => 'Total beli Rp '.number_format($amount, 0, ',', '.'),
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? 'Kasir',
        ]);

        return redirect()->route('kasir.stamps')->with('success', 'Restock '.$quantityPurchased.' pcs materai berhasil disimpan. Stok saat ini: '.$newStock.' pcs.');
    }
}

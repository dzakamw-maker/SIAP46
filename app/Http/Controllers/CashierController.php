<?php

namespace App\Http\Controllers;

use App\Models\BalanceMutation;
use App\Models\Customer;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashierController extends Controller
{
    public function dashboard(): View
    {
        $this->reconcileStampsStockIfNeeded();
        $this->ensureDefaultTransactionTypesExist();

        $types = TransactionType::where('is_active', true)->get();
        $stampsStock = StampDutyRecord::latest('id')->value('remaining_stock') ?? 0;
        $todayTransactions = Transaction::with(['customer', 'transactionType'])
            ->whereDate('transaction_date', today())
            ->latest()
            ->get();

        $openingBalance = DailyRecap::with('openedBy')->whereDate('recap_date', today())->first();
        $hasOpeningBalance = $openingBalance && $openingBalance->opening_bni_balance !== null;

        $previousRecap = DailyRecap::whereDate('recap_date', '<', today())->latest('recap_date')->first();
        $suggestedBniBalance = (float) ($previousRecap?->bni_balance_remaining ?? 0);

        $todayAttendance = StaffAttendance::whereDate('attendance_date', today())
            ->where('user_id', auth()->id())
            ->first();
        $hasAttendance = $todayAttendance !== null;
        $hasCheckedOut = $todayAttendance?->hasCheckedOut() ?? false;
        $hasActiveShift = $hasAttendance && ! $hasCheckedOut;
        $isTodayEodVerified = $openingBalance !== null && $openingBalance->verified_by !== null;
        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $liveBalances = DailyRecap::calculateSystemBalancesForDate(today(), $openingBalance);
        $liveBniBalance = $hasOpeningBalance ? $liveBalances['system_bni_balance'] : null;
        $liveCashBalance = $hasOpeningBalance ? $liveBalances['system_cash_amount'] : null;
        $pendingEodSummary = $openingBalance?->getPendingEodSummary($liveBalances);
        $todayMutations = BalanceMutation::with('user')
            ->whereDate('mutation_date', today())
            ->latest('id')
            ->get();
        $mutationTypes = BalanceMutation::TYPES;
        $maxDailyCashiers = max(1, Setting::getInt(Setting::MAX_DAILY_CASHIERS, 3));
        $activeCashiersCount = StaffAttendance::whereDate('attendance_date', today())
            ->whereNull('checked_out_at')
            ->count();
        $checkoutBlockedByEodReason = $hasActiveShift
            ? $this->resolveCheckoutEodBlockReason($openingBalance, $activeCashiersCount)
            : null;

        return view('cashier.dashboard', compact(
            'types',
            'stampsStock',
            'todayTransactions',
            'hasOpeningBalance',
            'openingBalance',
            'suggestedBniBalance',
            'todayAttendance',
            'hasAttendance',
            'hasCheckedOut',
            'hasActiveShift',
            'isTodayEodVerified',
            'stampSellingPrice',
            'liveBniBalance',
            'liveCashBalance',
            'todayMutations',
            'mutationTypes',
            'maxDailyCashiers',
            'activeCashiersCount',
            'pendingEodSummary',
            'checkoutBlockedByEodReason'
        ));
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $typeId = $request->query('transaction_type_id');
        $search = trim((string) $request->query('q', ''));

        if (! $typeId || $search === '') {
            return response()->json([]);
        }

        $query = Customer::where('transaction_type_id', $typeId)
            ->where('is_default', true)
            ->where(function ($q) use ($search) {
                $q->where('customer_identifier', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });

        $customers = $query->latest('updated_at')
            ->limit(10)
            ->get(['id', 'customer_identifier', 'customer_name', 'is_default']);

        return response()->json($customers);
    }

    public function checkCustomerDefault(Request $request): JsonResponse
    {
        $typeId = $request->query('transaction_type_id');
        $name = trim((string) $request->query('customer_name', ''));
        $identifier = trim((string) $request->query('customer_identifier', ''));

        if (! $typeId || $name === '') {
            return response()->json([
                'has_default' => false,
                'default_identifier' => null,
                'requires_verification' => true,
            ]);
        }

        $selectedType = TransactionType::find($typeId);
        $isSpp = $selectedType?->isSpp() ?? false;

        if ($isSpp && $identifier !== '' && ! str_starts_with($identifier, '98844565')) {
            $identifier = '98844565'.$identifier;
        }

        $defaultCustomer = Customer::where('transaction_type_id', $typeId)
            ->where('is_default', true)
            ->where(function ($q) use ($name) {
                $q->whereRaw('LOWER(customer_name) = ?', [strtolower($name)])
                    ->orWhere('customer_name', $name);
            })
            ->first();

        if ($defaultCustomer) {
            return response()->json([
                'has_default' => true,
                'default_identifier' => $defaultCustomer->customer_identifier,
                'is_current_default' => ($defaultCustomer->customer_identifier === $identifier),
                'requires_verification' => false,
            ]);
        }

        return response()->json([
            'has_default' => false,
            'default_identifier' => null,
            'requires_verification' => true,
        ]);
    }

    public function storeOpeningBalance(Request $request): RedirectResponse
    {
        if ($blocked = $this->guardActiveShift('opening_bni_balance')) {
            return $blocked;
        }

        if (DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'opening_bni_balance' => 'Loket hari ini sudah ditutup dan diverifikasi Guru. Saldo awal tidak dapat diubah.',
            ]);
        }

        if (DailyRecap::todayOpening()) {
            return back()->withErrors([
                'opening_bni_balance' => 'Loket hari ini sudah dibuka sebelumnya. Gunakan fitur Catat Mutasi Modal untuk menambah atau memindahkan dana di tengah shift.',
            ])->withInput();
        }

        $validated = $request->validate([
            'opening_bni_balance' => ['required', 'numeric', 'min:0'],
            'opening_cash_balance' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'opening_bni_balance.required' => 'Nominal saldo awal rekening Agen BNI wajib diisi.',
            'opening_bni_balance.numeric' => 'Nominal saldo awal BNI harus berupa angka valid.',
            'opening_bni_balance.min' => 'Nominal saldo awal BNI tidak boleh bernilai negatif.',
            'opening_cash_balance.numeric' => 'Nominal saldo kas fisik harus berupa angka valid.',
            'opening_cash_balance.min' => 'Nominal saldo kas fisik tidak boleh bernilai negatif.',
        ]);

        $bniBalance = (float) $validated['opening_bni_balance'];
        $cashBalance = (float) ($validated['opening_cash_balance'] ?? 0);

        DailyRecap::updateOrCreate(
            ['recap_date' => today()],
            [
                'opening_bni_balance' => $bniBalance,
                'opening_cash_balance' => $cashBalance,
                'bni_balance_remaining' => $bniBalance,
                'cash_amount' => $cashBalance,
                'opened_by' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()->route('kasir.dashboard')->with('success', 'Loket kasir berhasil dibuka! Saldo awal BNI Rp '.number_format($bniBalance, 0, ',', '.').' berhasil disimpan.');
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_note' => ['nullable', 'string', 'max:255'],
        ], [
            'student_note.max' => 'Catatan kehadiran maksimal 255 karakter.',
        ]);

        $existing = StaffAttendance::whereDate('attendance_date', today())
            ->where('user_id', auth()->id())
            ->first();

        if ($existing && $existing->hasCheckedOut()) {
            return back()->withErrors([
                'student_note' => 'Shift Anda hari ini sudah selesai. Hubungi Guru Pembimbing jika perlu mengubah catatan presensi.',
            ]);
        }

        $rawNote = trim((string) ($validated['student_note'] ?? ''));
        $note = $rawNote !== '' ? $rawNote : null;
        $isFirstCheckIn = $existing === null;

        if ($isFirstCheckIn && DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'student_note' => 'Presensi masuk ditutup karena laporan EOD hari ini sudah diverifikasi oleh Guru dan loket telah terkunci.',
            ]);
        }

        $quotaError = null;
        $attendance = DB::transaction(function () use ($existing, $isFirstCheckIn, $note, &$quotaError): ?StaffAttendance {
            if ($isFirstCheckIn) {
                $maxDailyCashiers = max(1, Setting::getInt(Setting::MAX_DAILY_CASHIERS, 3));
                $activeCashiersCount = StaffAttendance::whereDate('attendance_date', today())
                    ->whereNull('checked_out_at')
                    ->lockForUpdate()
                    ->count();

                if ($activeCashiersCount >= $maxDailyCashiers) {
                    $quotaError = "Kuota kasir yang sedang bertugas saat ini sudah penuh ({$activeCashiersCount}/{$maxDailyCashiers} siswa). Tunggu kasir lain presensi pulang atau hubungi Guru Pembimbing.";

                    return null;
                }
            }

            return StaffAttendance::updateOrCreate(
                [
                    'attendance_date' => today(),
                    'user_id' => auth()->id(),
                ],
                [
                    'checked_in_at' => $existing?->checked_in_at ?? now(),
                    'student_note' => $note,
                ]
            );
        });

        if ($quotaError !== null || ! $attendance) {
            return back()->withErrors([
                'student_note' => $quotaError ?? 'Kuota kasir aktif saat ini sudah penuh.',
            ]);
        }

        $message = $isFirstCheckIn
            ? 'Presensi masuk berhasil dicatat pada pukul '.$attendance->formattedCheckInTime().'!'
            : 'Catatan shift hari ini berhasil diperbarui!';

        return redirect()->route('kasir.dashboard')->with('success', $message);
    }

    public function checkoutAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_note' => ['nullable', 'string', 'max:255'],
        ], [
            'student_note.max' => 'Catatan kehadiran maksimal 255 karakter.',
        ]);

        $attendance = null;
        $alreadyCheckedOut = false;
        $blockedReason = null;

        DB::transaction(function () use ($request, $validated, &$attendance, &$alreadyCheckedOut, &$blockedReason) {
            $activeAttendances = StaffAttendance::whereDate('attendance_date', today())
                ->whereNull('checked_out_at')
                ->lockForUpdate()
                ->get();

            $attendance = $activeAttendances->firstWhere('user_id', auth()->id())
                ?? StaffAttendance::whereDate('attendance_date', today())
                    ->where('user_id', auth()->id())
                    ->first();

            if (! $attendance) {
                return;
            }

            if ($attendance->hasCheckedOut()) {
                $alreadyCheckedOut = true;

                return;
            }

            $recap = DailyRecap::whereDate('recap_date', today())->first();
            $blockedReason = $this->resolveCheckoutEodBlockReason($recap, $activeAttendances->count());

            if ($blockedReason !== null) {
                return;
            }

            $updates = [
                'checked_out_at' => now(),
            ];

            if ($request->exists('student_note')) {
                $rawNote = trim((string) ($validated['student_note'] ?? ''));
                $updates['student_note'] = $rawNote !== '' ? $rawNote : null;
            }

            $attendance->update($updates);
        });

        if (! $attendance) {
            return back()->withErrors([
                'student_note' => 'Anda belum mencatat presensi masuk hari ini.',
            ]);
        }

        if ($alreadyCheckedOut) {
            return redirect()->route('kasir.dashboard')
                ->with('success', 'Presensi pulang hari ini sudah tercatat pada pukul '.$attendance->formattedCheckOutTime().'.');
        }

        if ($blockedReason !== null) {
            return back()->withErrors([
                'student_note' => $blockedReason,
            ]);
        }

        return redirect()->route('kasir.dashboard')->with(
            'success',
            'Presensi pulang berhasil dicatat pada pukul '.$attendance->formattedCheckOutTime().' (Durasi shift: '.$attendance->formattedShiftDuration().').'
        );
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        if (DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'transaction_type_id' => 'Loket hari ini sudah ditutup dan diverifikasi Guru. Transaksi baru tidak dapat diproses.',
            ])->withInput();
        }

        $enforceGates = ! app()->runningUnitTests() || config('app.enforce_shift_gates', false);

        $hasOpening = DailyRecap::whereDate('recap_date', today())
            ->whereNotNull('opening_bni_balance')
            ->exists();

        if ($enforceGates && ! $hasOpening) {
            return back()->withErrors([
                'transaction_type_id' => 'Loket belum dibuka! Harap input saldo awal terlebih dahulu sebelum memulai transaksi.',
            ])->withInput();
        }

        if ($enforceGates && ($blocked = $this->guardActiveShift('transaction_type_id'))) {
            return $blocked->withInput();
        }

        $selectedType = TransactionType::find($request->input('transaction_type_id'));
        if ($selectedType && ! $selectedType->is_active) {
            return back()->withErrors([
                'transaction_type_id' => 'Layanan yang dipilih sedang dinonaktifkan oleh Admin.',
            ])->withInput();
        }

        $isMaterai = $selectedType?->isMaterai() ?? false;
        $isSpp = $selectedType?->isSpp() ?? false;

        $rules = [
            'transaction_type_id' => ['required', 'exists:transaction_types,id'],
            'customer_identifier' => [$isMaterai ? 'nullable' : 'required', 'string', 'max:255'],
            'customer_name' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'in:0,1,true,false'],
            'amount' => [$isMaterai ? 'nullable' : 'required', 'numeric', 'gt:0'],
            'stamp_quantity' => ['nullable', 'integer', 'min:1'],
            'cash_received' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];

        if ($isMaterai && ! $request->filled('amount') && ! $request->filled('stamp_quantity')) {
            $rules['stamp_quantity'] = ['required', 'integer', 'min:1'];
        }

        $validated = $request->validate($rules, [
            'transaction_type_id.required' => 'Jenis transaksi wajib dipilih.',
            'customer_identifier.required' => 'Identitas customer wajib diisi.',
            'customer_name.required' => 'Nama customer wajib diisi.',
            'amount.required' => 'Nominal uang transaksi wajib diisi.',
            'amount.gt' => 'Nominal uang transaksi harus lebih dari Rp 0.',
            'stamp_quantity.required' => 'Jumlah pembelian materai wajib diisi.',
            'stamp_quantity.min' => 'Jumlah pembelian materai minimal 1 pcs.',
            'stamp_quantity.integer' => 'Jumlah pembelian materai harus berupa angka bulat.',
            'cash_received.numeric' => 'Uang diterima harus berupa angka.',
            'cash_received.min' => 'Uang diterima tidak boleh bernilai negatif.',
        ]);

        $type = $selectedType ?? TransactionType::findOrFail($validated['transaction_type_id']);
        $stampsStock = StampDutyRecord::latest('id')->value('remaining_stock') ?? 0;

        $defaultStampPrice = (float) Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $quantityPurchased = 1;
        $stampPrice = $defaultStampPrice;

        if ($isMaterai) {
            $quantityPurchased = $request->filled('stamp_quantity') ? (int) $request->input('stamp_quantity') : 1;

            if ($stampsStock <= 0) {
                return back()->withErrors(['transaction_type_id' => 'Stok materai habis! Transaksi tidak dapat diproses.'])->withInput();
            }

            if ($stampsStock < $quantityPurchased) {
                return back()->withErrors(['stamp_quantity' => "Stok materai tidak mencukupi! Sisa stok: {$stampsStock} pcs."])->withInput();
            }

            $amount = $request->filled('amount') && ! $request->filled('stamp_quantity')
                ? (float) $validated['amount']
                : (float) ($quantityPurchased * $stampPrice);
            $adminFee = 0.0;
            $agentFee = 0.0;
        } else {
            $amount = (float) $validated['amount'];
            $adminFee = (float) ($type->default_admin_fee ?? 0);
            $agentFee = (float) ($type->default_agent_fee ?? 0);
        }

        $customerName = trim($validated['customer_name']);
        $customerIdent = trim((string) ($validated['customer_identifier'] ?? ''));

        if ($isSpp && $customerIdent !== '' && ! str_starts_with($customerIdent, '98844565')) {
            $customerIdent = '98844565'.$customerIdent;
        }

        if ($isMaterai && $customerIdent === '') {
            $customerIdent = 'MTR-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
        }

        $isDefaultInput = $request->input('is_default');

        // Cek apakah customer dengan nama ini sudah punya default ID
        $existingDefault = Customer::where('transaction_type_id', $type->id)
            ->where('is_default', true)
            ->where(function ($q) use ($customerName) {
                $q->whereRaw('LOWER(customer_name) = ?', [strtolower($customerName)])
                    ->orWhere('customer_name', $customerName);
            })
            ->first();

        // Tentukan nilai is_default
        $shouldBeDefault = false;
        if (! $isMaterai) {
            if ($isDefaultInput === '1' || $isDefaultInput === 1 || $isDefaultInput === true) {
                $shouldBeDefault = true;
            } elseif ($isDefaultInput === '0' || $isDefaultInput === 0 || $isDefaultInput === false) {
                $shouldBeDefault = false;
            } elseif ($existingDefault && $existingDefault->customer_identifier === $customerIdent) {
                $shouldBeDefault = true;
            }
        }

        $totalPayment = $amount + $adminFee;
        $dueAmount = $type->isTarikTunai() ? $adminFee : $totalPayment;
        $cashReceived = isset($validated['cash_received']) && $validated['cash_received'] !== ''
            ? (float) $validated['cash_received']
            : $dueAmount;

        if ($cashReceived < $dueAmount) {
            return back()->withErrors([
                'cash_received' => 'Uang diterima kurang dari tagihan (Rp '.number_format($dueAmount, 0, ',', '.').').',
            ])->withInput();
        }

        $changeAmount = max(0.0, $cashReceived - $dueAmount);
        $txNumber = 1;
        $createdTransaction = null;
        $createdCustomer = null;
        $insufficientBniBalance = null;

        DB::transaction(function () use (
            $type, $isMaterai, $shouldBeDefault, $existingDefault, $customerName, $customerIdent,
            $amount, $adminFee, $agentFee, $totalPayment, $cashReceived, $changeAmount, $validated,
            $quantityPurchased, $stampPrice, $stampsStock,
            &$txNumber, &$createdTransaction, &$createdCustomer, &$insufficientBniBalance
        ): void {
            $todayRecap = DailyRecap::whereDate('recap_date', today())
                ->lockForUpdate()
                ->first();

            $currentBniBalance = null;
            if ($todayRecap && $todayRecap->opening_bni_balance !== null) {
                $currentBniBalance = DailyRecap::calculateSystemBalancesForDate(today(), $todayRecap)['system_bni_balance'];
            } else {
                $latestTxToday = Transaction::whereDate('transaction_date', today())
                    ->whereNotNull('bni_balance_after')
                    ->latest('id')
                    ->first();

                if ($latestTxToday) {
                    $currentBniBalance = (float) $latestTxToday->bni_balance_after;
                }
            }

            $isTarikTunai = $type->isTarikTunai();

            $bniBalanceAfter = null;
            if ($currentBniBalance !== null) {
                if ($isMaterai) {
                    $bniBalanceAfter = $currentBniBalance;
                } elseif ($isTarikTunai) {
                    $bniBalanceAfter = $currentBniBalance + $amount;
                } else {
                    $bniBalanceAfter = $currentBniBalance - $amount;
                }
            }

            if (! $isMaterai && ! $isTarikTunai && $bniBalanceAfter !== null && $bniBalanceAfter < 0) {
                $insufficientBniBalance = $currentBniBalance;

                return;
            }

            // Jika diset default dan sebelumnya ada default lain untuk orang ini, nonaktifkan default sebelumnya
            if (! $isMaterai && $shouldBeDefault && $existingDefault && $existingDefault->customer_identifier !== $customerIdent) {
                $existingDefault->update(['is_default' => false]);
            }

            // Simpan / update identitas customer untuk jenis transaksi ini
            $createdCustomer = Customer::updateOrCreate(
                [
                    'transaction_type_id' => $type->id,
                    'customer_identifier' => $customerIdent,
                ],
                [
                    'customer_name' => $customerName,
                    'is_default' => $shouldBeDefault,
                    'last_edited_by' => auth()->id(),
                ]
            );

            $maxNumber = (int) Transaction::whereDate('transaction_date', today())
                ->lockForUpdate()
                ->max('transaction_number');
            $txNumber = $maxNumber + 1;

            $createdTransaction = Transaction::create([
                'transaction_number' => $txNumber,
                'transaction_date' => today(),
                'transaction_type_id' => $type->id,
                'customer_id' => $createdCustomer->id,
                'amount' => $amount,
                'admin_fee' => $adminFee,
                'agent_fee' => $agentFee,
                'total_payment' => $totalPayment,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'bni_balance_after' => $bniBalanceAfter,
                'cashier_id' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Kurangi stok materai jika transaksi materai
            if ($isMaterai) {
                StampDutyRecord::create([
                    'record_date' => today(),
                    'quantity_sold' => $quantityPurchased,
                    'quantity_purchased' => 0,
                    'remaining_stock' => max(0, $stampsStock - $quantityPurchased),
                    'amount' => $amount,
                    'cashier_id' => auth()->id(),
                    'notes' => 'Penjualan Materai '.$quantityPurchased.' pcs @ Rp '.number_format($stampPrice, 0, ',', '.').' (Transaksi #'.$txNumber.')',
                ]);
            }

            if ($bniBalanceAfter !== null && $todayRecap && ! $todayRecap->is_closed) {
                $todayRecap->update([
                    'bni_balance_remaining' => $bniBalanceAfter,
                ]);
            }
        });

        if ($insufficientBniBalance !== null) {
            return redirect()->back()
                ->withInput()
                ->withErrors([
                    'amount' => 'Saldo BNI tidak mencukupi (tersisa Rp '.number_format($insufficientBniBalance, 0, ',', '.').'). Silakan lakukan top-up BNI atau catat mutasi masuk terlebih dahulu.',
                ]);
        }

        DailyRecap::markNeedsEodUpdateForDate(today(), [
            'action' => 'transaction_created',
            'title' => 'Transaksi Baru #'.$txNumber,
            'detail' => $type->name.' • Rp '.number_format((float) ($createdTransaction?->amount ?? $amount), 0, ',', '.').' ('.$createdCustomer->customer_name.')',
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? 'Kasir',
        ]);

        return redirect()->route('kasir.dashboard')
            ->with('success', 'Transaksi #'.$txNumber.' ('.$type->name.') atas nama '.$createdCustomer->customer_name.' berhasil diproses!')
            ->with('receipt_transaction_id', $createdTransaction?->id);
    }

    public function transactions(Request $request): View
    {
        $dateRange = Transaction::extractReportDateRange($request);
        $filters = Transaction::extractReportFilters($request);

        $transactions = Transaction::filterReport($filters, $dateRange)
            ->paginate(15)
            ->withQueryString();

        $transactionTypes = TransactionType::orderBy('name')->get(['id', 'name']);
        $cashiers = User::orderBy('full_name')->get(['id', 'full_name', 'class_group']);

        return view('cashier.transactions', [
            'transactions' => $transactions,
            'transactionTypes' => $transactionTypes,
            'cashiers' => $cashiers,
            'startDate' => $dateRange['start_date'],
            'endDate' => $dateRange['end_date'],
            'selectedTypeId' => $filters['transaction_type_id'],
            'selectedCashierId' => $filters['cashier_id'],
            'search' => $filters['search'],
        ]);
    }

    public function downloadReceipt(Transaction $transaction): Response
    {
        $transaction->loadMissing(['customer', 'transactionType', 'cashier']);

        $dateSlug = $transaction->transaction_date?->format('Ymd') ?? now()->format('Ymd');
        $trxNumber = $transaction->transaction_number ?? $transaction->id;
        $filename = "struk_siap46_{$dateSlug}_trx{$trxNumber}.pdf";

        return Pdf::loadView('cashier.receipt-pdf', [
            'transaction' => $transaction,
        ])
            ->setPaper([0, 0, 226.77, 460], 'portrait')
            ->download($filename);
    }

    public function stamps(): View
    {
        $this->reconcileStampsStockIfNeeded();

        $stampsStock = StampDutyRecord::latest('id')->value('remaining_stock') ?? 0;
        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $recentRestocks = StampDutyRecord::with('cashier')
            ->where('quantity_purchased', '>', 0)
            ->latest('id')
            ->take(10)
            ->get();

        $hasActiveShift = $this->hasActiveShiftToday();

        return view('cashier.stamps', compact('stampsStock', 'recentRestocks', 'stampCostPrice', 'hasActiveShift'));
    }

    public function storeStamp(Request $request): RedirectResponse
    {
        if ($blocked = $this->guardActiveShift('quantity_purchased')) {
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

        $latestRecord = StampDutyRecord::latest('id')->first();
        $currentStock = $latestRecord ? (int) $latestRecord->remaining_stock : 0;
        $quantityPurchased = (int) $validated['quantity_purchased'];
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

    public function eod(): View
    {
        $recap = DailyRecap::with(['openedBy', 'recordedBy', 'verifiedBy'])->whereDate('recap_date', today())->first();
        $hasOpeningBalance = $recap && $recap->opening_bni_balance !== null;

        $systemBalances = DailyRecap::calculateSystemBalancesForDate(today(), $recap);
        $bniBalanceSystem = $systemBalances['system_bni_balance'];
        $cashInSystem = $systemBalances['system_cash_amount'];
        $stampsStock = $systemBalances['system_stamp_count'];
        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $hasActiveShift = $this->hasActiveShiftToday();
        $pendingEodSummary = $recap?->getPendingEodSummary($systemBalances);

        return view('cashier.eod', compact(
            'recap',
            'hasOpeningBalance',
            'bniBalanceSystem',
            'cashInSystem',
            'stampsStock',
            'stampCostPrice',
            'hasActiveShift',
            'pendingEodSummary'
        ));
    }

    public function storeEod(Request $request): RedirectResponse
    {
        if ($blocked = $this->guardActiveShift('actual_bni_balance')) {
            return $blocked->withInput();
        }

        if (DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'actual_bni_balance' => 'Laporan EOD hari ini sudah diverifikasi oleh Guru dan terkunci permanen.',
            ]);
        }

        $existingRecap = DailyRecap::whereDate('recap_date', today())->first();
        if ($existingRecap && $existingRecap->is_closed && ! $existingRecap->needs_eod_update && ! $request->boolean('is_revision')) {
            return back()->withErrors([
                'actual_bni_balance' => 'Laporan EOD hari ini sudah dikirim dan belum ada transaksi/perubahan baru. Klik tombol "Revisi Data" jika ingin memperbaiki angka fisik.',
            ]);
        }

        $validated = $request->validate([
            'actual_bni_balance' => ['required', 'numeric', 'min:0'],
            'actual_cash_amount' => ['required', 'numeric', 'min:0'],
            'actual_stamp_count' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'actual_bni_balance.required' => 'Sisa saldo BNI aktual wajib diisi.',
            'actual_bni_balance.numeric' => 'Saldo BNI aktual harus berupa angka.',
            'actual_cash_amount.required' => 'Total uang tunai fisik wajib diisi.',
            'actual_cash_amount.numeric' => 'Total uang tunai fisik harus berupa angka.',
            'actual_stamp_count.required' => 'Sisa materai fisik wajib diisi.',
            'actual_stamp_count.integer' => 'Sisa materai fisik harus berupa bilangan bulat.',
        ]);

        $systemBalances = DailyRecap::calculateSystemBalancesForDate(today());

        $bniActual = (float) $validated['actual_bni_balance'];
        $cashActual = (float) $validated['actual_cash_amount'];
        $stampCount = (int) $validated['actual_stamp_count'];
        $stampPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $stampTotalValue = $stampCount * $stampPrice;
        $grandTotal = $bniActual + $cashActual + $stampTotalValue;

        DailyRecap::updateOrCreate(
            ['recap_date' => today()],
            [
                'bni_balance_remaining' => $bniActual,
                'cash_amount' => $cashActual,
                'stamp_remaining_value' => $stampCount,
                'system_bni_balance' => $systemBalances['system_bni_balance'],
                'system_cash_amount' => $systemBalances['system_cash_amount'],
                'system_stamp_count' => $systemBalances['system_stamp_count'],
                'total' => $grandTotal,
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => auth()->id(),
                'is_closed' => true,
                'needs_eod_update' => false,
                'pending_eod_changes' => null,
            ]
        );

        return redirect()->route('kasir.eod')->with('success', 'Laporan Rekap Harian (EOD) berhasil dikirim dan tersimpan! Menunggu verifikasi dari Guru Pembimbing.');
    }

    public function showPasswordForm(): View
    {
        $user = auth()->user();

        return view('cashier.password', compact('user'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal harus 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        /** @var User $user */
        $user = auth()->user();
        $user->update([
            'password' => $validated['password'],
        ]);

        return redirect()->route('kasir.password')->with('success', 'Password akun Anda berhasil diperbarui!');
    }

    public function storeMutation(Request $request): RedirectResponse
    {
        if ($blocked = $this->guardActiveShift('amount')) {
            return $blocked->withInput();
        }

        if (DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'amount' => 'Loket hari ini sudah ditutup dan diverifikasi Guru. Mutasi modal baru tidak dapat dicatat.',
            ])->withInput();
        }

        $todayRecap = DailyRecap::todayOpening();
        if (! $todayRecap) {
            return back()->withErrors([
                'amount' => 'Loket hari ini belum dibuka! Harap input saldo awal terlebih dahulu sebelum mencatat mutasi modal.',
            ])->withInput();
        }

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(array_keys(BalanceMutation::TYPES))],
            'amount' => ['required', 'numeric', 'min:1000'],
            'notes' => [
                Rule::requiredIf(fn (): bool => BalanceMutation::requiresNotes((string) $request->input('type'))),
                'nullable',
                'string',
                'max:255',
            ],
        ], [
            'type.required' => 'Jenis mutasi modal wajib dipilih.',
            'type.in' => 'Jenis mutasi modal tidak valid.',
            'amount.required' => 'Nominal mutasi wajib diisi.',
            'amount.numeric' => 'Nominal mutasi harus berupa angka.',
            'amount.min' => 'Nominal mutasi minimal Rp 1.000.',
            'notes.required' => 'Catatan wajib diisi untuk jenis mutasi ini.',
        ]);

        $amount = (float) $validated['amount'];
        $deltas = BalanceMutation::deltasFor($validated['type'], $amount);

        DB::transaction(function () use ($validated, $amount, $deltas): void {
            $lockedRecap = DailyRecap::whereDate('recap_date', today())
                ->lockForUpdate()
                ->first();

            BalanceMutation::ensureSufficientBalances(today(), $deltas, $lockedRecap);

            BalanceMutation::create([
                'mutation_date' => today(),
                'type' => $validated['type'],
                'amount' => $amount,
                'bni_delta' => $deltas['bni_delta'],
                'cash_delta' => $deltas['cash_delta'],
                'user_id' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($lockedRecap && ! $lockedRecap->is_closed && abs($deltas['bni_delta']) > 0) {
                $updatedBalances = DailyRecap::calculateSystemBalancesForDate(today(), $lockedRecap);
                $lockedRecap->update([
                    'bni_balance_remaining' => $updatedBalances['system_bni_balance'],
                ]);
            }
        });

        $label = BalanceMutation::TYPES[$validated['type']]['label'];

        DailyRecap::markNeedsEodUpdateForDate(today(), [
            'action' => 'mutation_created',
            'title' => 'Mutasi: '.$label,
            'detail' => 'Rp '.number_format($amount, 0, ',', '.').(! empty($validated['notes']) ? ' • '.$validated['notes'] : ''),
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? 'Kasir',
        ]);

        return redirect()->route('kasir.dashboard')
            ->with('success', $label.' sebesar Rp '.number_format($amount, 0, ',', '.').' berhasil dicatat.');
    }

    /**
     * Rekonsiliasi otomatis data sisa stok materai jika terdapat anomali atau record orphan dari pembatalan transaksi.
     */
    private function reconcileStampsStockIfNeeded(): void
    {
        $needsRecount = false;

        // 1. Bersihkan record pembatalan cacat dari bug destroyTransaction lama (quantity_purchased = 1, notes null, amount >= 20000)
        $buggyRecords = StampDutyRecord::where('quantity_purchased', 1)
            ->whereNull('notes')
            ->where('amount', '>=', 20000)
            ->get();

        foreach ($buggyRecords as $buggy) {
            $buggy->delete();
            $needsRecount = true;
        }

        // 2. Cek apakah ada record penjualan materai yang transaksinya sudah dihapus dari sistem
        $saleRecords = StampDutyRecord::where('quantity_sold', '>', 0)->get();
        foreach ($saleRecords as $sale) {
            if (preg_match('/Transaksi #(\d+)/', (string) $sale->notes, $matches)) {
                $trxNumber = $matches[1];
                $exists = Transaction::whereDate('transaction_date', $sale->record_date)
                    ->where('transaction_number', $trxNumber)
                    ->exists();
                if (! $exists) {
                    $sale->delete();
                    $needsRecount = true;
                }
            }
        }

        // 3. Jika ada record yang dibersihkan, rekonsiliasi ulang seluruh rantai remaining_stock
        if ($needsRecount) {
            $records = StampDutyRecord::orderBy('id', 'asc')->get();
            $running = 0;
            foreach ($records as $rec) {
                $running = max(0, $running + (int) $rec->quantity_purchased - (int) $rec->quantity_sold);
                if ($rec->remaining_stock !== $running) {
                    $rec->update(['remaining_stock' => $running]);
                }
            }
        }
    }

    /**
     * Pastikan jenis transaksi default seperti Bayar SPP tersedia di database.
     */
    private function ensureDefaultTransactionTypesExist(): void
    {
        TransactionType::firstOrCreate(
            ['code' => 'bayar_spp'],
            [
                'name' => 'Bayar SPP',
                'default_admin_fee' => TransactionType::defaultAdminFeeForCode('bayar_spp'),
                'default_agent_fee' => TransactionType::defaultAgentFeeForCode('bayar_spp'),
                'is_active' => true,
            ]
        );
    }

    private function todayUserAttendance(): ?StaffAttendance
    {
        return StaffAttendance::whereDate('attendance_date', today())
            ->where('user_id', auth()->id())
            ->first();
    }

    private function hasActiveShiftToday(): bool
    {
        $attendance = $this->todayUserAttendance();

        return $attendance !== null && ! $attendance->hasCheckedOut();
    }

    private function resolveCheckoutEodBlockReason(?DailyRecap $recap, int $activeCashiersCount): ?string
    {
        if (! $recap || $recap->opening_bni_balance === null || $activeCashiersCount > 1) {
            return null;
        }

        if (! $recap->is_closed) {
            return 'Anda adalah kasir aktif terakhir hari ini. Kirim laporan EOD terlebih dahulu sebelum melakukan presensi pulang.';
        }

        if ($recap->needs_eod_update) {
            return 'Anda adalah kasir aktif terakhir hari ini dan laporan EOD berstatus Perlu Update EOD. Perbarui laporan EOD terlebih dahulu sebelum melakukan presensi pulang.';
        }

        return null;
    }

    private function guardActiveShift(string $errorKey = 'attendance'): ?RedirectResponse
    {
        $enforceGates = ! app()->runningUnitTests() || config('app.enforce_shift_gates', false);
        if (! $enforceGates) {
            return null;
        }

        $attendance = $this->todayUserAttendance();
        if (! $attendance) {
            return back()->withErrors([
                $errorKey => 'Akun Anda dalam mode read-only karena belum mencatat presensi masuk hari ini.',
            ]);
        }

        if ($attendance->hasCheckedOut()) {
            return back()->withErrors([
                $errorKey => 'Shift Anda hari ini sudah selesai (presensi pulang). Akun dalam mode read-only.',
            ]);
        }

        return null;
    }
}

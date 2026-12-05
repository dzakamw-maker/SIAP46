<?php

namespace App\Http\Controllers;

use App\Models\BalanceMutation;
use App\Models\Customer;
use App\Models\DailyRecap;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use App\Services\FinanceReportService;
use App\Services\ReportExportService;
use App\Services\SimpleSpreadsheetReader;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    private const ALLOWED_ROLES = ['Admin', 'Kasir'];

    public function dashboard(?FinanceReportService $financeReport = null): View
    {
        $financeReport ??= app(FinanceReportService::class);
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

        $todayRecap = DailyRecap::with(['openedBy', 'verifiedBy'])->whereDate('recap_date', $today)->first();
        $latestBniRecap = DailyRecap::latest('recap_date')->first();
        if ($todayRecap && $todayRecap->opening_bni_balance !== null) {
            $liveBalances = DailyRecap::calculateSystemBalancesForDate($today, $todayRecap);
            $latestBniBalance = $todayRecap->is_closed
                ? (float) ($todayRecap->bni_balance_remaining ?? $liveBalances['system_bni_balance'])
                : $liveBalances['system_bni_balance'];
        } else {
            $latestBniBalance = (float) ($latestBniRecap?->bni_balance_remaining ?? 0);
        }

        $maxCashiersCount = max(1, Setting::getInt(Setting::MAX_DAILY_CASHIERS, 3));
        $totalCashiersCount = $maxCashiersCount;
        $presentCashiersCount = StaffAttendance::whereDate('attendance_date', $today)
            ->whereNull('checked_out_at')
            ->distinct('user_id')
            ->count('user_id');

        $recentTransactions = Transaction::with(['customer', 'transactionType'])
            ->latest('id')
            ->limit(5)
            ->get();

        $todayAttendances = StaffAttendance::with('user')
            ->whereDate('attendance_date', $today)
            ->latest('id')
            ->limit(5)
            ->get();

        $trendDays = $financeReport->dailyTrend(14, $today);
        $topServices = $financeReport->topServices($today->copy()->subDays(29)->toDateString(), $todayStr, 5);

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
            'recentTransactions',
            'todayAttendances',
            'trendDays',
            'topServices'
        ));
    }

    public function transactions(Request $request): View
    {
        $dateRange = $this->extractDateRange($request);
        $filters = $this->extractTransactionFilters($request);

        $transactions = $this->buildTransactionsQuery($filters, $dateRange)
            ->paginate(15)
            ->withQueryString();

        $transactionTypes = TransactionType::orderBy('name')->get(['id', 'name']);
        $cashiers = User::orderBy('full_name')->get(['id', 'full_name', 'class_group']);

        return view('admin.transactions', [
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

    public function exportTransactions(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        $dateRange = $this->extractDateRange($request);
        $filters = $this->extractTransactionFilters($request);

        $transactions = $this->buildTransactionsQuery($filters, $dateRange)->get();

        $totalAmount = (float) $transactions->sum('amount');
        $totalAdminFee = (float) $transactions->sum('admin_fee');
        $totalPayment = (float) $transactions->sum('total_payment');

        $filterNotes = [];
        if ($filters['transaction_type_id'] !== null) {
            $typeName = TransactionType::where('id', $filters['transaction_type_id'])->value('name');
            if ($typeName) {
                $filterNotes[] = 'Jenis: '.$typeName;
            }
        }
        if ($filters['cashier_id'] !== null) {
            $cashierName = User::where('id', $filters['cashier_id'])->value('full_name');
            if ($cashierName) {
                $filterNotes[] = 'Kasir: '.$cashierName;
            }
        }
        if ($filters['search'] !== '') {
            $filterNotes[] = 'Cari: "'.$filters['search'].'"';
        }

        $metadata = $this->formatExportMetadata(
            $dateRange['period_label'],
            $filterNotes,
            $transactions->count().' transaksi',
        );

        $dateSlug = now()->format('Y-m-d_His');

        if ($format === 'excel') {
            $headers = [
                'No. Trx',
                'Tanggal',
                'Nama Nasabah',
                'No. Rekening / ID',
                'Jenis Transaksi',
                'Kasir',
                'Nominal',
                'Biaya Admin',
                'Total Bayar',
                'Uang Dibayar',
                'Kembalian',
                'Saldo BNI Setelah',
                'Catatan',
            ];

            $rows = $transactions->map(static function (Transaction $trx): array {
                return [
                    '#'.$trx->transaction_number,
                    $trx->transaction_date?->format('d/m/Y') ?? '-',
                    $trx->customer?->customer_name ?? '-',
                    $trx->customer?->customer_identifier ?? '-',
                    $trx->transactionType?->name ?? '-',
                    $trx->cashier?->full_name ?? '-',
                    (float) $trx->amount,
                    (float) $trx->admin_fee,
                    (float) $trx->total_payment,
                    $trx->cash_received !== null ? (float) $trx->cash_received : null,
                    $trx->change_amount !== null ? (float) $trx->change_amount : null,
                    $trx->bni_balance_after !== null ? (float) $trx->bni_balance_after : null,
                    $trx->notes ?? '-',
                ];
            })->all();

            $totalRow = [
                'TOTAL',
                '',
                $transactions->count().' Transaksi',
                '',
                '',
                '',
                $totalAmount,
                $totalAdminFee,
                $totalPayment,
                null,
                null,
                null,
                '',
            ];

            return $exporter->downloadExcel(
                "laporan_transaksi_{$dateSlug}.xlsx",
                'Laporan Transaksi — SIAP46 Agen BNI 46 Sekolah',
                $metadata,
                $headers,
                $rows,
                [6, 7, 8, 9, 10, 11],
                [],
                $totalRow,
            );
        }

        return $exporter->downloadPdf(
            "laporan_transaksi_{$dateSlug}.pdf",
            'admin.exports.transactions-pdf',
            [
                'reportTitle' => 'Laporan Transaksi Agen BNI 46',
                'metadata' => $metadata,
                'transactions' => $transactions,
                'summary' => [
                    'count' => $transactions->count(),
                    'total_amount' => $totalAmount,
                    'total_admin_fee' => $totalAdminFee,
                    'total_payment' => $totalPayment,
                ],
            ],
            'landscape',
        );
    }

    public function destroyTransaction(Transaction $transaction): RedirectResponse
    {
        $txDate = $transaction->transaction_date
            ? Carbon::parse($transaction->transaction_date)
            : today();

        if (DailyRecap::isLockedForDate($txDate)) {
            return redirect()->route('admin.transactions')->with(
                'error',
                'Transaksi #'.$transaction->transaction_number.' tidak dapat dihapus karena laporan EOD tanggal '.$txDate->format('d/m/Y').' sudah diverifikasi Guru.'
            );
        }

        $trxNumber = $transaction->transaction_number;
        $txTypeName = $transaction->transactionType?->name ?? 'Transaksi';
        $txAmount = (float) $transaction->amount;

        DB::transaction(function () use ($transaction, $txDate): void {
            $recap = DailyRecap::whereDate('recap_date', $txDate)->first();

            // Tentukan saldo awal hari sebelum transaksi pertama untuk rekalkulasi rantai BNI
            $startingBalance = null;
            if ($recap && $recap->opening_bni_balance !== null) {
                $startingBalance = (float) $recap->opening_bni_balance;
            } else {
                $firstTrackedTx = Transaction::with('transactionType')
                    ->whereDate('transaction_date', $txDate)
                    ->whereNotNull('bni_balance_after')
                    ->orderBy('id')
                    ->first();

                if ($firstTrackedTx) {
                    $firstType = $firstTrackedTx->transactionType;
                    if ($firstType?->isMaterai()) {
                        $startingBalance = (float) $firstTrackedTx->bni_balance_after;
                    } elseif ($firstType?->isTarikTunai()) {
                        $startingBalance = (float) $firstTrackedTx->bni_balance_after - (float) $firstTrackedTx->amount;
                    } else {
                        $startingBalance = (float) $firstTrackedTx->bni_balance_after + (float) $firstTrackedTx->amount;
                    }
                }
            }

            $isMaterai = $transaction->transactionType?->isMaterai() ?? false;

            if ($isMaterai) {
                $relatedStamp = StampDutyRecord::whereDate('record_date', $txDate)
                    ->where('quantity_sold', '>', 0)
                    ->where('notes', 'like', '%(Transaksi #'.$transaction->transaction_number.')%')
                    ->latest('id')
                    ->first();

                $defaultSellPrice = max(1, Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000));
                $quantityToRestore = $relatedStamp ? (int) $relatedStamp->quantity_sold : 0;
                if ($quantityToRestore <= 0) {
                    $quantityToRestore = (int) max(1, round($transaction->amount / $defaultSellPrice));
                }

                if ($relatedStamp) {
                    // Perbarui sisa stok pada record-record setelah record penjualan ini jika ada
                    StampDutyRecord::where('id', '>', $relatedStamp->id)
                        ->increment('remaining_stock', $quantityToRestore);

                    // Hapus catatan penjualan materai yang terkait
                    $relatedStamp->delete();
                } else {
                    // Fallback jika record penjualan lama tidak ditemukan
                    $latestStamp = StampDutyRecord::latest('id')->first();
                    $currentStock = $latestStamp ? (int) $latestStamp->remaining_stock : 0;
                    StampDutyRecord::create([
                        'record_date' => today(),
                        'quantity_sold' => 0,
                        'quantity_purchased' => 0,
                        'remaining_stock' => $currentStock + $quantityToRestore,
                        'amount' => 0,
                        'cashier_id' => auth()->id(),
                        'notes' => "Pengembalian Stok (Pembatalan Transaksi #{$transaction->transaction_number} - {$quantityToRestore} pcs)",
                    ]);
                }
            }

            $customer = $transaction->customer;
            $transaction->delete();

            if ($customer && $customer->transactions()->count() === 0) {
                $customer->delete();
            }

            // Rekalkulasi berantai bni_balance_after & mutasi modal untuk tanggal yang sama
            if ($startingBalance !== null) {
                $this->recalculateDailyBniTrail(Carbon::parse($txDate), $startingBalance);
            }
        });

        DailyRecap::markNeedsEodUpdateForDate($txDate, [
            'action' => 'transaction_deleted',
            'title' => 'Hapus Transaksi #'.$trxNumber,
            'detail' => $txTypeName.' • Rp '.number_format($txAmount, 0, ',', '.'),
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? 'Admin',
        ]);

        return redirect()->route('admin.transactions')
            ->with('success', "Transaksi #{$trxNumber} berhasil dihapus.");
    }

    public function attendance(Request $request): View
    {
        $dateRange = $this->extractDateRange($request);
        $filters = $this->extractAttendanceFilters($request);

        $attendances = $this->buildAttendanceQuery($filters, $dateRange)
            ->paginate(15)
            ->withQueryString();

        $cashiers = User::orderBy('full_name')->get(['id', 'full_name', 'class_group']);
        $maxCashiersCount = max(1, Setting::getInt(Setting::MAX_DAILY_CASHIERS, 3));

        return view('admin.attendance', [
            'attendances' => $attendances,
            'cashiers' => $cashiers,
            'maxCashiersCount' => $maxCashiersCount,
            'startDate' => $dateRange['start_date'],
            'endDate' => $dateRange['end_date'],
            'selectedCashierId' => $filters['cashier_id'],
            'search' => $filters['search'],
        ]);
    }

    public function updateCashierQuota(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'max_daily_cashiers' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'max_daily_cashiers.required' => 'Target jumlah kasir harian wajib diisi.',
            'max_daily_cashiers.integer' => 'Target kasir harian harus berupa angka bulat.',
            'max_daily_cashiers.min' => 'Target kasir harian minimal 1 siswa.',
            'max_daily_cashiers.max' => 'Target kasir harian maksimal 20 siswa.',
        ]);

        Setting::setValue(Setting::MAX_DAILY_CASHIERS, (string) $validated['max_daily_cashiers']);

        return redirect()->route('admin.attendance')
            ->with('success', 'Target kasir harian berhasil diperbarui menjadi '.$validated['max_daily_cashiers'].' siswa.');
    }

    public function exportAttendance(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        $dateRange = $this->extractDateRange($request);
        $filters = $this->extractAttendanceFilters($request);

        $attendances = $this->buildAttendanceQuery($filters, $dateRange)->get();

        $uniqueStaffCount = $attendances->pluck('user_id')->filter()->unique()->count();
        $evaluatedCount = $attendances->filter(fn (StaffAttendance $att) => filled($att->teacher_note))->count();
        $checkedOutCount = $attendances->filter(fn (StaffAttendance $att) => $att->hasCheckedOut())->count();

        $filterNotes = [];
        if ($filters['cashier_id'] !== null) {
            $cashierName = User::where('id', $filters['cashier_id'])->value('full_name');
            if ($cashierName) {
                $filterNotes[] = 'Petugas: '.$cashierName;
            }
        }
        if ($filters['search'] !== '') {
            $filterNotes[] = 'Cari: "'.$filters['search'].'"';
        }

        $metadata = $this->formatExportMetadata(
            $dateRange['period_label'],
            $filterNotes,
            $attendances->count().' presensi',
        );

        $dateSlug = now()->format('Y-m-d_His');

        if ($format === 'excel') {
            $headers = [
                'No',
                'Tanggal',
                'Nama Petugas / Kasir',
                'NIS',
                'Kelas',
                'Jam Masuk',
                'Jam Pulang',
                'Durasi Shift',
                'Catatan Siswa',
                'Catatan Guru',
            ];

            $rows = $attendances->values()->map(static function (StaffAttendance $att, int $index): array {
                return [
                    $index + 1,
                    $att->attendance_date?->format('d/m/Y') ?? '-',
                    $att->user?->full_name ?? '-',
                    $att->user?->student_number ?? '-',
                    $att->user?->class_group ?? '-',
                    $att->formattedCheckInTime(),
                    $att->formattedCheckOutTime(),
                    $att->formattedShiftDuration(),
                    $att->student_note ?? '-',
                    $att->teacher_note ?? '-',
                ];
            })->all();

            $totalRow = [
                'RINGKASAN',
                $attendances->count().' Presensi',
                'Petugas Unik: '.$uniqueStaffCount,
                '',
                '',
                '',
                'Selesai Shift: '.$checkedOutCount,
                '',
                'Dinilai Guru: '.$evaluatedCount,
                '',
            ];

            return $exporter->downloadExcel(
                "rekap_presensi_{$dateSlug}.xlsx",
                'Rekap Presensi Kasir — SIAP46 Agen BNI 46 Sekolah',
                $metadata,
                $headers,
                $rows,
                [],
                [0],
                $totalRow,
            );
        }

        return $exporter->downloadPdf(
            "rekap_presensi_{$dateSlug}.pdf",
            'admin.exports.attendance-pdf',
            [
                'reportTitle' => 'Laporan Rekap Presensi Kasir',
                'metadata' => $metadata,
                'attendances' => $attendances,
                'summary' => [
                    'count' => $attendances->count(),
                    'unique_staff' => $uniqueStaffCount,
                    'evaluated_count' => $evaluatedCount,
                    'checked_out_count' => $checkedOutCount,
                ],
            ],
            'landscape',
        );
    }

    public function updateAttendance(Request $request, StaffAttendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'checked_in_time' => ['nullable', 'date_format:H:i'],
            'checked_out_time' => ['nullable', 'date_format:H:i'],
            'student_note' => ['nullable', 'string', 'max:255'],
            'teacher_note' => ['nullable', 'string', 'max:255'],
        ], [
            'checked_in_time.date_format' => 'Format jam masuk harus JJ:MM (contoh 07:30).',
            'checked_out_time.date_format' => 'Format jam pulang harus JJ:MM (contoh 12:30).',
            'student_note.max' => 'Catatan siswa maksimal 255 karakter.',
            'teacher_note.max' => 'Catatan guru maksimal 255 karakter.',
        ]);

        $dateStr = $attendance->attendance_date?->format('Y-m-d') ?? today()->format('Y-m-d');
        $timezone = config('app.timezone');

        $checkedInAt = $attendance->checked_in_at;
        if ($request->exists('checked_in_time')) {
            $checkedInAt = filled($validated['checked_in_time'] ?? null)
                ? Carbon::createFromFormat('Y-m-d H:i', $dateStr.' '.$validated['checked_in_time'], $timezone)
                : null;
        }

        $checkedOutAt = $attendance->checked_out_at;
        if ($request->exists('checked_out_time')) {
            $checkedOutAt = filled($validated['checked_out_time'] ?? null)
                ? Carbon::createFromFormat('Y-m-d H:i', $dateStr.' '.$validated['checked_out_time'], $timezone)
                : null;
        }

        if ($checkedOutAt !== null && $checkedInAt === null) {
            return back()->withErrors([
                'checked_out_time' => 'Jam masuk harus diisi terlebih dahulu sebelum mengisi jam pulang.',
            ]);
        }

        if ($checkedInAt !== null && $checkedOutAt !== null && $checkedOutAt->lt($checkedInAt)) {
            return back()->withErrors([
                'checked_out_time' => 'Jam pulang tidak boleh lebih awal dari jam masuk.',
            ]);
        }

        $attendance->update([
            'checked_in_at' => $checkedInAt,
            'checked_out_at' => $checkedOutAt,
            'student_note' => filled($validated['student_note'] ?? null) ? trim($validated['student_note']) : null,
            'teacher_note' => filled($validated['teacher_note'] ?? null) ? trim($validated['teacher_note']) : null,
        ]);

        return back()->with('success', 'Data presensi '.$attendance->user?->full_name.' berhasil diperbarui!');
    }

    public function users(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $selectedRole = trim((string) $request->query('role', ''));
        $selectedStatus = $request->query('status');

        $roles = $this->availableRoles();
        $adminRoleId = $roles->firstWhere('name', 'Admin')?->id;

        $users = User::with('role')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%")
                        ->orWhere('class_group', 'like', "%{$search}%");
                });
            })
            ->when($selectedRole !== '', function ($query) use ($selectedRole) {
                $query->whereRelation('role', 'name', $selectedRole);
            })
            ->when($selectedStatus !== null && $selectedStatus !== '', function ($query) use ($selectedStatus) {
                $query->where('is_active', (bool) $selectedStatus);
            })
            ->orderByRaw('
                CASE
                    WHEN users.id = ? THEN 0
                    WHEN role_id = ? THEN 1
                    ELSE 2
                END
            ', [auth()->id() ?? 0, $adminRoleId ?? 0])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $cashierQuery = User::whereRelation('role', 'name', 'Kasir')
            ->where('id', '!=', auth()->id() ?? 0);
        $cashierCount = (clone $cashierQuery)->count();
        $activeCashierCount = (clone $cashierQuery)->where('is_active', true)->count();
        $inactiveCashierCount = $cashierCount - $activeCashierCount;

        return view('admin.users', compact(
            'users',
            'search',
            'selectedRole',
            'selectedStatus',
            'roles',
            'cashierCount',
            'activeCashierCount',
            'inactiveCashierCount'
        ));
    }

    public function cashierOptions(): JsonResponse
    {
        $cashierUsers = User::whereRelation('role', 'name', 'Kasir')
            ->where('id', '!=', auth()->id() ?? 0)
            ->orderByRaw("CASE WHEN student_number IS NULL OR student_number = '' THEN 1 ELSE 0 END")
            ->orderBy('student_number')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'username', 'student_number', 'class_group', 'is_active']);

        $historyIdsMap = array_flip(User::idsWithOperationalHistory($cashierUsers->pluck('id')));

        $cashiers = $cashierUsers->map(fn (User $cashier): array => [
            'id' => $cashier->id,
            'full_name' => $cashier->full_name,
            'username' => $cashier->username,
            'student_number' => $cashier->student_number,
            'nis_prefix' => self::extractNisPrefix($cashier->student_number),
            'class_group' => $cashier->class_group,
            'is_active' => (bool) $cashier->is_active,
            'has_history' => isset($historyIdsMap[$cashier->id]),
        ])->values();

        return response()->json(['cashiers' => $cashiers]);
    }

    public function createUser(): View
    {
        $roles = $this->availableRoles();

        return view('admin.users-create', compact('roles'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'role_id' => ['required', $this->allowedRoleRule()],
            'student_number' => ['nullable', 'string', 'max:50'],
            'class_group' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['required', 'boolean'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan, silakan pilih username lain.',
            'role_id.required' => 'Role wajib dipilih.',
            'role_id.exists' => 'Role yang dipilih tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal harus 6 karakter.',
        ]);

        User::create($validated);

        return redirect()->route('admin.users')->with('success', 'User '.$validated['full_name'].' berhasil ditambahkan!');
    }

    public function downloadUserTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_siswa_kasir.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            // Tulis UTF-8 BOM agar Excel membukanya langsung rapi terpisah kolom
            fwrite($handle, "\xEF\xBB\xBF");

            // Header kolom
            fputcsv($handle, ['Nama Siswa', 'NIS', 'Kelas', 'Username', 'Password'], ',');

            // Contoh data
            fputcsv($handle, ['Agus Setiawan', '123456789', 'XI RPL 1', 'agus.setiawan', 'password'], ',');
            fputcsv($handle, ['Budi Santoso', '123456790', 'XI RPL 1', 'budi.santoso', 'password'], ',');
            fputcsv($handle, ['Dewi Lestari', '123456791', 'XI RPL 2', 'dewi.lestari', 'password'], ',');

            fclose($handle);
        }, 200, $headers);
    }

    public function importUsers(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'default_password' => ['nullable', 'string', 'min:6'],
        ], [
            'file.required' => 'File spreadsheet (Excel / CSV) wajib dipilih.',
            'file.mimes' => 'Format file harus berupa Excel (.xlsx) atau .csv.',
            'file.max' => 'Ukuran file maksimal adalah 5MB.',
            'default_password.min' => 'Password default minimal harus 6 karakter.',
        ]);

        $file = $request->file('file');
        $rows = SimpleSpreadsheetReader::read($file->getRealPath(), $file->getClientOriginalExtension());

        if (empty($rows)) {
            return back()->with('error', 'File Excel kosong atau tidak dapat dibaca.');
        }

        $kasirRole = Role::firstOrCreate(
            ['name' => 'Kasir'],
            ['description' => 'Siswa / Kasir BNI']
        );

        $fallbackPassword = $request->filled('default_password')
            ? (string) $request->input('default_password')
            : null;

        $corruptedTokens = ['#ref!', '#n/a', '#value!', '#name?', 'nan', '-', 'null', 'undefined', 'belum', 'sudah', 'abstain'];

        $exactSkipKeywords = [
            'nama', 'nama siswa', 'nama lengkap', 'nis', 'nisn', 'no', 'nomor',
            'no.', 'no urut', 'nomor urut', 'l/p', 'jk', 'jenis kelamin',
        ];

        $prefixSkipKeywords = [
            'mengetahui', 'wali kelas', 'wali', 'guru', 'wakasek', 'kurikulum', 'kepala sekolah', 'rekapitulasi',
            'keterangan', 'daftar hadir', 'tahun pelajaran', 'tahun ajaran', 'bulan',
            'jumlah', 'total', 'catatan', 'gaya belajar',
            'yayasan', 'smk', 'smk wikrama', 'jl.', 'jalan', 'telp', 'email', 'website', 'http', 'www', 'rombel', 'kelas',
        ];

        $detectHeaderMap = function (array $row): ?array {
            $map = [
                'name' => null,
                'nis' => null,
                'class' => null,
                'jurusan' => null,
                'grade' => null,
                'username' => null,
                'password' => null,
            ];
            $hasExplicitNis = false;

            foreach ($row as $idx => $cell) {
                $norm = strtolower(trim((string) $cell));
                if ($norm === '') {
                    continue;
                }

                if (in_array($norm, ['nama', 'nama siswa', 'nama lengkap', 'full_name', 'name', 'student_name', 'nama peserta didik'], true)) {
                    $map['name'] = $idx;
                } elseif (in_array($norm, ['nis', 'no induk', 'nomor induk', 'nipd', 'nis/nisn'], true)) {
                    $map['nis'] = $idx;
                    $hasExplicitNis = true;
                } elseif (! $hasExplicitNis && in_array($norm, ['nisn', 'student_number', 'no_induk'], true)) {
                    $map['nis'] = $idx;
                } elseif (in_array($norm, ['rombel reguler', 'rombel', 'class_group', 'kelas / rombel', 'rombongan belajar'], true)) {
                    $map['class'] = $idx;
                } elseif (in_array($norm, ['kelas', 'tingkat', 'class'], true)) {
                    $map['grade'] = $idx;
                    if ($map['class'] === null) {
                        $map['class'] = $idx;
                    }
                } elseif (in_array($norm, ['program keahlian', 'kompetensi keahlian', 'jurusan'], true)) {
                    $map['jurusan'] = $idx;
                } elseif (in_array($norm, ['username', 'user', 'id login', 'id_login'], true)) {
                    $map['username'] = $idx;
                } elseif (in_array($norm, ['password', 'pass', 'kata sandi', 'kata_sandi'], true)) {
                    $map['password'] = $idx;
                }
            }

            if ($map['name'] !== null || $map['nis'] !== null) {
                if ($map['name'] === null && $map['nis'] === 1 && isset($row[2])) {
                    $map['name'] = 2;
                }
                if ($map['nis'] === null && $map['name'] === 2 && isset($row[1])) {
                    $map['nis'] = 1;
                }

                return $map;
            }

            return null;
        };

        // Deteksi letak baris header awal (scan hingga 15 baris pertama)
        $headerRowIndex = null;
        $colMap = [
            'name' => null,
            'nis' => null,
            'class' => null,
            'jurusan' => null,
            'grade' => null,
            'username' => null,
            'password' => null,
        ];
        $detectedClassFromTitle = null;

        $maxScan = min(15, count($rows));
        for ($r = 0; $r < $maxScan; $r++) {
            $parsedMap = $detectHeaderMap($rows[$r]);
            if ($parsedMap !== null && ($parsedMap['name'] !== null || $parsedMap['nis'] !== null)) {
                $headerRowIndex = $r;
                $colMap = $parsedMap;
                break;
            }

            $rowCombinedText = implode(' ', $rows[$r]);
            if ($detectedClassFromTitle === null && preg_match('/(?:rombel|kelas)\s*[:\s-]?\s*([A-Za-z0-9\-\.\/]+(?:\s+(?!tahun|semester|tp|ta)[A-Za-z0-9\-\.\/]+)*)/i', $rowCombinedText, $m)) {
                $cand = trim($m[1]);
                if (! in_array(strtolower($cand), ['campuran', 'mpls', 'matrikulasi', '#ref!', 'nan'], true)) {
                    $detectedClassFromTitle = $cand;
                }
            }
        }

        if ($headerRowIndex !== null) {
            $startIndex = $headerRowIndex + 1;
        } else {
            $startIndex = 0;
            $firstRow = $rows[0];
            $isCol0Numeric = isset($firstRow[0]) && is_numeric(trim($firstRow[0]));
            $isCol1Numeric = isset($firstRow[1]) && is_numeric(trim($firstRow[1]));

            if ($isCol0Numeric && $isCol1Numeric && isset($firstRow[2])) {
                $colMap = [
                    'name' => 2,
                    'nis' => 1,
                    'class' => 3,
                    'jurusan' => null,
                    'grade' => null,
                    'username' => null,
                    'password' => null,
                ];
            } else {
                $colMap = [
                    'name' => 0,
                    'nis' => 1,
                    'class' => 2,
                    'jurusan' => null,
                    'grade' => null,
                    'username' => 3,
                    'password' => 4,
                ];
            }
        }

        $createdCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use (
            $rows,
            $startIndex,
            $colMap,
            $detectedClassFromTitle,
            $detectHeaderMap,
            $corruptedTokens,
            $fallbackPassword,
            $kasirRole,
            $exactSkipKeywords,
            $prefixSkipKeywords,
            &$createdCount,
            &$updatedCount,
            &$skippedCount
        ) {
            $totalRows = count($rows);
            $activeClassTitle = $detectedClassFromTitle;

            for ($i = $startIndex; $i < $totalRows; $i++) {
                $row = $rows[$i];

                // 1. Cek apakah baris ini merupakan header tabel baru (skenario multi-table dalam 1 file)
                $dynamicMap = $detectHeaderMap($row);
                if ($dynamicMap !== null && ($dynamicMap['name'] !== null || $dynamicMap['nis'] !== null)) {
                    $colMap = $dynamicMap;

                    continue;
                }

                // 2. Cek apakah ada penanda kelas/rombel baru pada judul tabel (hindari Wali Kelas)
                $rowCombinedText = implode(' ', $row);
                if (! preg_match('/wali\s*kelas/i', $rowCombinedText) && preg_match('/(?:rombel|(?<!wali\s)kelas)\s*[:\s-]?\s*([A-Za-z0-9\-\.\/]+(?:\s+(?!tahun|semester|tp|ta|guru|s\.pd|s\.m|m\.pd)[A-Za-z0-9\-\.\/]+)*)/i', $rowCombinedText, $m)) {
                    $cand = ltrim(trim($m[1]), ": \t\n\r\0\x0B");
                    if (! in_array(strtolower($cand), ['campuran', 'mpls', 'matrikulasi', '#ref!', 'nan'], true)) {
                        $activeClassTitle = $cand;
                    }
                }

                // 3. Ekstrak dan sanitasi Nama Lengkap
                $fullName = isset($colMap['name'], $row[$colMap['name']]) ? trim((string) $row[$colMap['name']]) : '';

                if ($fullName === '' || is_numeric($fullName)) {
                    continue;
                }

                // Abaikan jika cell diawali tanda baca atau berupa informasi kontak/link/yayasan
                if (str_starts_with($fullName, ':') || str_starts_with($fullName, '-') || str_starts_with($fullName, '.')) {
                    continue;
                }

                $lowerName = strtolower($fullName);

                if (preg_match('/(?:@|www\.|\.sch\.id|\.com|telp\.|0251-)/i', $lowerName)) {
                    continue;
                }

                // Abaikan jika cell berisi token formula rusak Excel (#REF!, NaN, dst)
                if (in_array($lowerName, $corruptedTokens, true)) {
                    continue;
                }

                // Abaikan jika cell ternyata berisi jenis kelamin (L/P/Laki-Laki/Perempuan)
                if (in_array($lowerName, ['l', 'p', 'laki-laki', 'perempuan', 'pria', 'wanita'], true)) {
                    if (isset($row[2]) && ! in_array(strtolower(trim($row[2])), ['l', 'p', 'laki-laki', 'perempuan'], true) && ! is_numeric(trim($row[2]))) {
                        $fullName = trim((string) $row[2]);
                        $lowerName = strtolower($fullName);
                    } else {
                        continue;
                    }
                }

                if (in_array($lowerName, $exactSkipKeywords, true)) {
                    continue;
                }

                $isHeaderOrSummary = false;
                foreach ($prefixSkipKeywords as $prefix) {
                    if (str_starts_with($lowerName, $prefix)) {
                        $isHeaderOrSummary = true;
                        break;
                    }
                }
                if ($isHeaderOrSummary) {
                    continue;
                }

                // Abaikan jika baris nama guru / kepsek / wakasek di tanda tangan
                if (preg_match('/^(?:nunuk mujiana|irma rohima|siti syarifah|zulfa tri astuti|komalasari|wakasek|guru mata pelajaran)/i', $lowerName)) {
                    continue;
                }

                // 4. Ekstrak dan sanitasi NIS
                $nis = isset($colMap['nis'], $row[$colMap['nis']]) ? trim((string) $row[$colMap['nis']]) : null;
                if ($nis !== null) {
                    $lowerNis = strtolower($nis);
                    if (in_array($lowerNis, $corruptedTokens, true) || ! is_numeric(preg_replace('/[^0-9]/', '', $nis))) {
                        $nis = null;
                    }
                }

                // 5. Ekstrak dan sanitasi Kelas / Rombel
                $class = isset($colMap['class'], $row[$colMap['class']]) ? trim((string) $row[$colMap['class']]) : null;
                if ($class !== null && in_array(strtolower($class), $corruptedTokens, true)) {
                    $class = null;
                }

                // Jika kolom rombel bernilai kosong / #REF!, coba bentuk dari kelas (tingkat) + program keahlian jika ada
                if ($class === null || $class === '') {
                    $grade = isset($colMap['grade'], $row[$colMap['grade']]) ? trim((string) $row[$colMap['grade']]) : '';
                    $jurusan = isset($colMap['jurusan'], $row[$colMap['jurusan']]) ? trim((string) $row[$colMap['jurusan']]) : '';
                    if ($grade !== '' && ! in_array(strtolower($grade), $corruptedTokens, true)) {
                        $class = $grade.($jurusan !== '' && ! in_array(strtolower($jurusan), $corruptedTokens, true) ? ' '.$jurusan : '');
                    } elseif ($jurusan !== '' && ! in_array(strtolower($jurusan), $corruptedTokens, true)) {
                        $class = $jurusan;
                    }
                }

                if (($class === null || $class === '') && $activeClassTitle !== null) {
                    $class = $activeClassTitle;
                }

                $userSpecified = isset($colMap['username'], $row[$colMap['username']]) ? trim((string) $row[$colMap['username']]) : '';
                $passSpecified = isset($colMap['password'], $row[$colMap['password']]) ? trim((string) $row[$colMap['password']]) : '';

                $username = $userSpecified;
                if ($username === '') {
                    if ($nis !== null && $nis !== '') {
                        $username = $nis;
                    } else {
                        $username = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $fullName));
                    }
                }

                if ($username === '') {
                    $skippedCount++;

                    continue;
                }

                if ($passSpecified !== '') {
                    $passwordToUse = $passSpecified;
                } elseif ($nis !== null && $nis !== '') {
                    $passwordToUse = $nis;
                } elseif ($fallbackPassword !== null) {
                    $passwordToUse = $fallbackPassword;
                } else {
                    $passwordToUse = $username;
                }

                $existing = User::where('username', $username)->first();
                if ($existing) {
                    $updateData = [
                        'full_name' => $fullName,
                        'role_id' => $kasirRole->id,
                        'is_active' => true,
                    ];
                    if ($nis !== null && $nis !== '') {
                        $updateData['student_number'] = $nis;
                    }
                    if ($class !== null && $class !== '') {
                        $updateData['class_group'] = $class;
                    }
                    if ($passSpecified !== '') {
                        $updateData['password'] = $passSpecified;
                    }
                    $existing->update($updateData);
                    $updatedCount++;
                } else {
                    User::create([
                        'full_name' => $fullName,
                        'username' => $username,
                        'student_number' => $nis,
                        'class_group' => $class,
                        'password' => $passwordToUse,
                        'role_id' => $kasirRole->id,
                        'is_active' => true,
                    ]);
                    $createdCount++;
                }
            }
        });

        $totalProcessed = $createdCount + $updatedCount;
        if ($totalProcessed === 0) {
            return back()->with('error', 'Tidak ada data siswa yang valid untuk diimpor.');
        }

        $message = "Import berhasil! {$createdCount} siswa baru berhasil ditambahkan sebagai Kasir";
        if ($updatedCount > 0) {
            $message .= ", {$updatedCount} data siswa diperbarui";
        }
        if ($skippedCount > 0) {
            $message .= ", {$skippedCount} baris dilewati";
        }
        $message .= '.';

        return redirect()->route('admin.users')->with('success', $message);
    }

    public function editUser(User $user): View
    {
        $roles = $this->availableRoles();

        return view('admin.users-edit', compact('user', 'roles'));
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,'.$user->id],
            'role_id' => ['required', $this->allowedRoleRule()],
            'student_number' => ['nullable', 'string', 'max:50'],
            'class_group' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['required', 'boolean'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan, silakan pilih username lain.',
            'role_id.required' => 'Role wajib dipilih.',
            'role_id.exists' => 'Role yang dipilih tidak valid.',
            'password.min' => 'Password minimal harus 6 karakter.',
        ]);

        // Cegah perubahan yang membahayakan jika user ini satu-satunya Admin tersisa
        $user->loadMissing('role');
        if ($user->role && $user->role->name === 'Admin') {
            $totalAdmin = User::whereRelation('role', 'name', 'Admin')->count();
            if ($totalAdmin <= 1) {
                $adminRole = Role::where('name', 'Admin')->first();
                if ($adminRole && (int) $request->role_id !== (int) $adminRole->id) {
                    return back()->withErrors(['role_id' => 'Tidak dapat mengubah role karena user ini adalah satu-satunya Admin yang tersisa di sistem.'])->withInput();
                }

                if (! $request->boolean('is_active')) {
                    return back()->withErrors(['is_active' => 'Tidak dapat menonaktifkan satu-satunya Admin yang tersisa di sistem.'])->withInput();
                }
            }
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.users')->with('success', 'Data user '.$user->full_name.' berhasil diperbarui!');
    }

    public function deleteUser(User $user): View|RedirectResponse
    {
        if ($blockedRedirect = $this->ensureCanDeleteUser($user)) {
            return $blockedRedirect;
        }

        return view('admin.users-delete', compact('user'));
    }

    public function destroyUser(User $user): RedirectResponse
    {
        if ($blockedRedirect = $this->ensureCanDeleteUser($user)) {
            return $blockedRedirect;
        }

        $fullName = $user->full_name;
        $user->delete();

        return redirect()->route('admin.users')->with('success', 'User '.$fullName.' berhasil dihapus secara permanen.');
    }

    public function activateCashiers(Request $request): RedirectResponse
    {
        return $this->toggleSelectedCashiersStatus($request, true);
    }

    public function deactivateAllCashiers(Request $request): RedirectResponse
    {
        return $this->toggleSelectedCashiersStatus($request, false);
    }

    public function toggleUserStatus(User $user): RedirectResponse
    {
        if ($user->id === (auth()->id() ?? 0)) {
            return back(fallback: route('admin.users'))
                ->with('error', 'Anda tidak dapat mengubah status aktif akun Anda sendiri.');
        }

        $user->loadMissing('role');
        $nextActive = ! $user->is_active;

        if (! $nextActive && $user->role?->name === 'Admin') {
            $otherActiveAdminExists = User::whereRelation('role', 'name', 'Admin')
                ->where('id', '!=', $user->id)
                ->where('is_active', true)
                ->exists();

            if (! $otherActiveAdminExists) {
                return back(fallback: route('admin.users'))
                    ->with('error', 'Tidak dapat menonaktifkan satu-satunya Admin aktif yang tersisa di sistem.');
            }
        }

        $user->update(['is_active' => $nextActive]);
        $statusLabel = $nextActive ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back(fallback: route('admin.users'))
            ->with('success', "Akun {$user->full_name} berhasil {$statusLabel}.");
    }

    private function toggleSelectedCashiersStatus(Request $request, bool $targetActive): RedirectResponse
    {
        $resolved = $this->resolveSelectedCashiers($request);
        if (isset($resolved['error'])) {
            return $resolved['error'];
        }

        $targetCashiers = User::whereIn('id', $resolved['ids'])
            ->where('is_active', ! $targetActive);

        $count = $targetCashiers->count();
        if ($count === 0) {
            $emptyMessage = $targetActive
                ? 'Tidak ada akun Kasir nonaktif yang perlu diaktifkan dari pilihan tersebut.'
                : 'Tidak ada akun Kasir aktif yang perlu dinonaktifkan dari pilihan tersebut.';

            return redirect()->route('admin.users')->with('error', $emptyMessage);
        }

        $targetCashiers->update(['is_active' => $targetActive]);

        $successMessage = $targetActive
            ? "Berhasil mengaktifkan kembali {$count} akun Kasir terpilih."
            : "Berhasil menonaktifkan {$count} akun Kasir terpilih. Histori transaksi dan presensi tetap tersimpan aman.";

        return redirect()->route('admin.users')->with('success', $successMessage);
    }

    public function deleteAllCashiers(Request $request): RedirectResponse
    {
        $resolved = $this->resolveSelectedCashiers($request);
        if (isset($resolved['error'])) {
            return $resolved['error'];
        }

        $cashierIds = $resolved['ids'];
        if (User::anyHasOperationalHistory($cashierIds)) {
            return redirect()->route('admin.users')->with(
                'error',
                'Sebagian kasir yang dipilih sudah memiliki histori transaksi, presensi, materai, mutasi, atau EOD sehingga tidak boleh dihapus permanen. Gunakan fitur "Nonaktifkan Kasir" agar histori audit tetap aman.'
            );
        }

        $count = count($cashierIds);
        User::whereIn('id', $cashierIds)->delete();

        return redirect()->route('admin.users')->with('success', "Berhasil menghapus {$count} akun Kasir terpilih secara permanen.");
    }

    public function eod(Request $request): View
    {
        $dateRange = $this->extractDateRange($request);
        $verificationStatus = $this->extractVerificationStatus($request);

        $recaps = $this->buildEodQuery($verificationStatus, $dateRange)
            ->paginate(15)
            ->withQueryString();

        $eodAudits = [];
        $pendingEodSummaries = [];
        foreach ($recaps as $recap) {
            $eodAudits[$recap->id] = $recap->resolveExpectedAndDiscrepancy();
            $pendingEodSummaries[$recap->id] = $recap->getPendingEodSummary();
        }

        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);

        return view('admin.eod', [
            'recaps' => $recaps,
            'eodAudits' => $eodAudits,
            'pendingEodSummaries' => $pendingEodSummaries,
            'stampSellingPrice' => $stampSellingPrice,
            'stampCostPrice' => $stampCostPrice,
            'startDate' => $dateRange['start_date'],
            'endDate' => $dateRange['end_date'],
            'verificationStatus' => $verificationStatus,
        ]);
    }

    public function eodDetail(DailyRecap $dailyRecap): JsonResponse
    {
        $dailyRecap->loadMissing(['openedBy', 'recordedBy', 'verifiedBy']);
        $audit = $dailyRecap->resolveExpectedAndDiscrepancy();
        $date = $dailyRecap->recap_date ?? today();

        $transactions = Transaction::with(['transactionType', 'cashier', 'customer'])
            ->whereDate('transaction_date', $date)
            ->orderBy('id')
            ->get();

        $mutations = BalanceMutation::with('user')
            ->whereDate('mutation_date', $date)
            ->orderBy('id')
            ->get();

        $stamps = StampDutyRecord::with('cashier')
            ->whereDate('record_date', $date)
            ->orderBy('id')
            ->get();

        $onDutyCashiers = StaffAttendance::with('user')
            ->whereDate('attendance_date', $date)
            ->orderBy('id')
            ->get()
            ->unique('user_id')
            ->map(static fn (StaffAttendance $attendance): array => [
                'full_name' => $attendance->user?->full_name ?? 'Kasir',
                'class_group' => $attendance->user?->class_group,
            ])
            ->values();

        return response()->json([
            'recap' => [
                'id' => $dailyRecap->id,
                'recap_date' => $dailyRecap->recap_date?->format('d/m/Y') ?? '-',
                'is_closed' => (bool) $dailyRecap->is_closed,
                'needs_eod_update' => (bool) $dailyRecap->needs_eod_update,
                'is_verified' => $dailyRecap->verified_by !== null,
                'opening_bni_balance' => $dailyRecap->opening_bni_balance !== null ? (float) $dailyRecap->opening_bni_balance : null,
                'opening_cash_balance' => $dailyRecap->opening_cash_balance !== null ? (float) $dailyRecap->opening_cash_balance : null,
                'actual_bni_balance' => $dailyRecap->bni_balance_remaining !== null ? (float) $dailyRecap->bni_balance_remaining : null,
                'actual_cash_amount' => $dailyRecap->cash_amount !== null ? (float) $dailyRecap->cash_amount : null,
                'actual_stamp_count' => $dailyRecap->stamp_remaining_value !== null ? (int) $dailyRecap->stamp_remaining_value : null,
                'opened_by' => $dailyRecap->openedBy?->full_name,
                'recorded_by' => $dailyRecap->recordedBy?->full_name,
                'recorded_class' => $dailyRecap->recordedBy?->class_group,
                'verified_by' => $dailyRecap->verifiedBy?->full_name,
                'notes' => $dailyRecap->notes,
            ],
            'audit' => $audit,
            'pending_eod_summary' => $dailyRecap->getPendingEodSummary(),
            'summary' => [
                'transaction_count' => $transactions->count(),
                'total_amount' => (float) $transactions->sum('amount'),
                'total_admin_fee' => (float) $transactions->sum('admin_fee'),
                'total_payment' => (float) $transactions->sum('total_payment'),
                'mutation_count' => $mutations->count(),
                'stamp_record_count' => $stamps->count(),
            ],
            'transactions' => $transactions->map(static fn (Transaction $tx): array => [
                'id' => $tx->id,
                'time' => $tx->created_at?->format('H:i') ?? '-',
                'service_name' => $tx->transactionType?->name ?? 'Layanan',
                'customer_name' => $tx->customer_name ?? $tx->customer?->name ?? 'Umum',
                'cashier_name' => $tx->cashier?->full_name ?? '-',
                'amount' => (float) $tx->amount,
                'admin_fee' => (float) $tx->admin_fee,
                'total_payment' => (float) $tx->total_payment,
                'notes' => $tx->notes,
            ])->values(),
            'mutations' => $mutations->map(static fn (BalanceMutation $mutation): array => [
                'id' => $mutation->id,
                'time' => $mutation->created_at?->format('H:i') ?? '-',
                'type_label' => BalanceMutation::TYPES[$mutation->type]['label'] ?? $mutation->type,
                'amount' => (float) $mutation->amount,
                'bni_delta' => (float) $mutation->bni_delta,
                'cash_delta' => (float) $mutation->cash_delta,
                'user_name' => $mutation->user?->full_name ?? '-',
                'notes' => $mutation->notes,
            ])->values(),
            'stamps' => $stamps->map(static fn (StampDutyRecord $stamp): array => [
                'id' => $stamp->id,
                'time' => $stamp->created_at?->format('H:i') ?? '-',
                'quantity_purchased' => (int) $stamp->quantity_purchased,
                'quantity_sold' => (int) $stamp->quantity_sold,
                'remaining_stock' => (int) $stamp->remaining_stock,
                'amount' => (float) $stamp->amount,
                'cashier_name' => $stamp->cashier?->full_name ?? '-',
                'notes' => $stamp->notes,
            ])->values(),
            'on_duty_cashiers' => $onDutyCashiers,
        ]);
    }

    public function exportEod(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        $dateRange = $this->extractDateRange($request);
        $verificationStatus = $this->extractVerificationStatus($request);

        $recaps = $this->buildEodQuery($verificationStatus, $dateRange)->get();

        $eodAudits = [];
        foreach ($recaps as $recap) {
            $eodAudits[$recap->id] = $recap->resolveExpectedAndDiscrepancy();
        }

        $verifiedCount = $recaps->filter(fn (DailyRecap $recap) => $recap->verified_by !== null)->count();
        $pendingCount = $recaps->filter(fn (DailyRecap $recap) => $recap->is_closed && $recap->verified_by === null)->count();
        $latestRecap = $recaps->first();

        $filterNotes = [];
        if ($verificationStatus === 'verified') {
            $filterNotes[] = 'Status: Terverifikasi';
        } elseif ($verificationStatus === 'pending') {
            $filterNotes[] = 'Status: Menunggu Verifikasi';
        }

        $metadata = $this->formatExportMetadata(
            $dateRange['period_label'],
            $filterNotes,
            $recaps->count().' hari rekap',
        );

        $dateSlug = now()->format('Y-m-d_His');

        if ($format === 'excel') {
            $headers = [
                'No',
                'Tanggal',
                'Dibuka Oleh',
                'Saldo Awal BNI',
                'Kasir EOD',
                'Saldo BNI Aktual',
                'Selisih BNI',
                'Uang Kas Fisik',
                'Selisih Kas',
                'Sisa Materai (pcs)',
                'Selisih Materai (pcs)',
                'Total Valuasi',
                'Status',
                'Verifikator',
                'Catatan',
            ];

            $rows = $recaps->values()->map(static function (DailyRecap $recap, int $index) use ($eodAudits): array {
                $audit = $eodAudits[$recap->id];

                return [
                    $index + 1,
                    $recap->recap_date?->format('d/m/Y') ?? '-',
                    $recap->openedBy?->full_name ?? '-',
                    $recap->opening_bni_balance !== null ? (float) $recap->opening_bni_balance : null,
                    $recap->recordedBy?->full_name ?? ($recap->is_closed ? 'Kasir Umum' : '-'),
                    $recap->is_closed
                        ? ($recap->bni_balance_remaining !== null ? (float) $recap->bni_balance_remaining : null)
                        : (float) $audit['system_bni_balance'],
                    $audit['diff_bni'],
                    $recap->is_closed
                        ? ($recap->cash_amount !== null ? (float) $recap->cash_amount : null)
                        : (float) $audit['system_cash_amount'],
                    $audit['diff_cash'],
                    $recap->is_closed
                        ? ($recap->stamp_remaining_value !== null ? (int) $recap->stamp_remaining_value : null)
                        : (int) $audit['system_stamp_count'],
                    $audit['diff_stamp'],
                    $recap->total !== null ? (float) $recap->total : null,
                    $recap->verified_by
                        ? 'Terverifikasi'
                        : ($recap->is_closed
                            ? ($recap->needs_eod_update ? 'Perlu Update EOD' : 'Menunggu Verifikasi')
                            : 'Loket Aktif (Belum EOD)'),
                    $recap->verifiedBy?->full_name ?? '-',
                    $recap->notes ?? '-',
                ];
            })->all();

            $totalRow = [
                'RINGKASAN',
                $recaps->count().' Hari',
                'Terverifikasi: '.$verifiedCount,
                null,
                'Menunggu: '.$pendingCount,
                $latestRecap?->bni_balance_remaining !== null ? (float) $latestRecap->bni_balance_remaining : null,
                null,
                $latestRecap?->cash_amount !== null ? (float) $latestRecap->cash_amount : null,
                null,
                null,
                null,
                null,
                '',
                '',
                'Saldo BNI & Kas pada ringkasan adalah posisi tanggal terbaru.',
            ];

            return $exporter->downloadExcel(
                "rekap_harian_eod_{$dateSlug}.xlsx",
                'Laporan Rekap Harian (EOD) — SIAP46 Agen BNI 46 Sekolah',
                $metadata,
                $headers,
                $rows,
                [3, 5, 6, 7, 8, 11],
                [0, 9, 10],
                $totalRow,
            );
        }

        return $exporter->downloadPdf(
            "rekap_harian_eod_{$dateSlug}.pdf",
            'admin.exports.eod-pdf',
            [
                'reportTitle' => 'Laporan Rekonsiliasi Harian (End of Day)',
                'metadata' => $metadata,
                'recaps' => $recaps,
                'eodAudits' => $eodAudits,
                'summary' => [
                    'count' => $recaps->count(),
                    'verified_count' => $verifiedCount,
                    'pending_count' => $pendingCount,
                    'latest_bni_balance' => (float) ($latestRecap?->bni_balance_remaining ?? 0),
                    'latest_cash_amount' => (float) ($latestRecap?->cash_amount ?? 0),
                ],
            ],
            'landscape',
        );
    }

    public function services(): View
    {
        $services = TransactionType::orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $defaultAdminFee = TransactionType::DEFAULT_ADMIN_FEE;
        $defaultAgentFee = TransactionType::DEFAULT_AGENT_FEE;

        return view('admin.services', compact('services', 'stampSellingPrice', 'defaultAdminFee', 'defaultAgentFee'));
    }

    public function storeService(Request $request): RedirectResponse
    {
        $validated = $this->validateServiceRequest($request);

        $baseCode = Str::slug($validated['name'], '_');
        if ($baseCode === '') {
            $baseCode = 'layanan';
        }

        $code = $baseCode;
        $suffix = 2;
        while (TransactionType::where('code', $code)->exists()) {
            $code = $baseCode.'_'.$suffix;
            $suffix++;
        }

        $service = new TransactionType([
            'code' => $code,
            'name' => trim($validated['name']),
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        $service->default_admin_fee = $service->isMaterai()
            ? 0
            : (float) $validated['default_admin_fee'];
        $service->default_agent_fee = $service->isMaterai()
            ? 0
            : (float) $validated['default_agent_fee'];
        $service->save();

        return redirect()->route('admin.services')->with('success', 'Layanan '.$service->name.' berhasil ditambahkan!');
    }

    public function updateService(Request $request, TransactionType $transactionType): RedirectResponse
    {
        $validated = $this->validateServiceRequest($request);

        $adminFee = $transactionType->isMaterai()
            ? 0
            : (float) $validated['default_admin_fee'];
        $agentFee = $transactionType->isMaterai()
            ? 0
            : (float) $validated['default_agent_fee'];

        $transactionType->update([
            'name' => trim($validated['name']),
            'default_admin_fee' => $adminFee,
            'default_agent_fee' => $agentFee,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()->route('admin.services')->with('success', 'Layanan '.$transactionType->name.' berhasil diperbarui!');
    }

    public function destroyService(TransactionType $transactionType): RedirectResponse
    {
        $hasUsage = Transaction::where('transaction_type_id', $transactionType->id)->exists()
            || Customer::where('transaction_type_id', $transactionType->id)->exists();

        if ($hasUsage) {
            return back()->withErrors([
                'service' => 'Layanan '.$transactionType->name.' tidak dapat dihapus karena sudah memiliki riwayat transaksi atau pelanggan. Silakan nonaktifkan layanan ini.',
            ]);
        }

        $name = $transactionType->name;
        $transactionType->delete();

        return redirect()->route('admin.services')->with('success', 'Layanan '.$name.' berhasil dihapus!');
    }

    /**
     * Validasi input form tambah/edit layanan.
     *
     * @return array<string, mixed>
     */
    private function validateServiceRequest(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'default_admin_fee' => ['required', 'numeric', 'min:0'],
            'default_agent_fee' => ['required', 'numeric', 'min:0', 'lte:default_admin_fee'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama layanan wajib diisi.',
            'default_admin_fee.required' => 'Tarif admin wajib diisi.',
            'default_admin_fee.numeric' => 'Tarif admin harus berupa angka.',
            'default_admin_fee.min' => 'Tarif admin tidak boleh bernilai negatif.',
            'default_agent_fee.required' => 'Fee agen wajib diisi.',
            'default_agent_fee.numeric' => 'Fee agen harus berupa angka.',
            'default_agent_fee.min' => 'Fee agen tidak boleh bernilai negatif.',
            'default_agent_fee.lte' => 'Fee agen tidak boleh melebihi Tarif Admin.',
        ]);
    }

    public function updateStampSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'stamp_selling_price' => ['required', 'numeric', 'min:0', 'gte:stamp_cost_price'],
            'stamp_cost_price' => ['required', 'numeric', 'min:0'],
        ], [
            'stamp_selling_price.required' => 'Harga jual materai wajib diisi.',
            'stamp_selling_price.numeric' => 'Harga jual materai harus berupa angka.',
            'stamp_selling_price.min' => 'Harga jual materai tidak boleh negatif.',
            'stamp_selling_price.gte' => 'Harga jual materai tidak boleh lebih kecil dari harga beli (modal).',
            'stamp_cost_price.required' => 'Harga beli (modal) materai wajib diisi.',
            'stamp_cost_price.numeric' => 'Harga beli (modal) materai harus berupa angka.',
            'stamp_cost_price.min' => 'Harga beli (modal) materai tidak boleh negatif.',
        ]);

        Setting::setValue(Setting::STAMP_SELLING_PRICE, (int) round((float) $validated['stamp_selling_price']));
        Setting::setValue(Setting::STAMP_COST_PRICE, (int) round((float) $validated['stamp_cost_price']));

        return back()->with('success', 'Pengaturan harga jual & harga modal materai berhasil diperbarui!');
    }

    public function verifyEod(Request $request, DailyRecap $dailyRecap)
    {
        if (! $dailyRecap->is_closed) {
            return back()->withErrors([
                'eod' => 'Laporan EOD tanggal '.$dailyRecap->recap_date->format('d/m/Y').' belum dapat diverifikasi karena kasir belum mengirim laporan tutup shift (EOD).',
            ]);
        }

        if ($dailyRecap->verified_by !== null) {
            return back()->withErrors([
                'eod' => 'Laporan EOD tanggal '.$dailyRecap->recap_date->format('d/m/Y').' sudah diverifikasi sebelumnya.',
            ]);
        }

        if ($dailyRecap->needs_eod_update) {
            return back()->withErrors([
                'eod' => 'Laporan EOD tanggal '.$dailyRecap->recap_date->format('d/m/Y').' perlu diperbarui oleh kasir terlebih dahulu karena ada transaksi atau perubahan data setelah EOD terakhir dikirim.',
            ]);
        }

        $dailyRecap->update([
            'verified_by' => auth()->id(),
            'notes' => $request->filled('teacher_note')
                ? ($dailyRecap->notes ? $dailyRecap->notes.' | Catatan Guru: '.$request->teacher_note : 'Catatan Guru: '.$request->teacher_note)
                : $dailyRecap->notes,
        ]);

        return back()->with('success', 'Laporan Rekap Harian tanggal '.$dailyRecap->recap_date->format('d/m/Y').' berhasil diverifikasi!');
    }

    /**
     * Validasi dan normalisasi rentang tanggal filter laporan.
     *
     * @return array{start_date: ?string, end_date: ?string, period_label: string}
     */
    private function extractDateRange(Request $request): array
    {
        return Transaction::extractReportDateRange($request);
    }

    /**
     * Ekstrak filter khusus halaman Laporan Transaksi.
     *
     * @return array{transaction_type_id: ?int, cashier_id: ?int, search: string}
     */
    private function extractTransactionFilters(Request $request): array
    {
        return Transaction::extractReportFilters($request);
    }

    /**
     * Ekstrak filter khusus halaman Rekap Presensi.
     *
     * @return array{cashier_id: ?int, search: string}
     */
    private function extractAttendanceFilters(Request $request): array
    {
        return [
            'cashier_id' => $request->filled('cashier_id') ? (int) $request->query('cashier_id') : null,
            'search' => trim((string) $request->query('search', '')),
        ];
    }

    /**
     * Ekstrak filter status verifikasi halaman Rekap Harian (EOD).
     */
    private function extractVerificationStatus(Request $request): string
    {
        $status = (string) $request->query('verification_status', '');

        return in_array($status, ['verified', 'pending'], true) ? $status : '';
    }

    /**
     * Query terpusat untuk Laporan Transaksi (dipakai oleh tampilan web dan export).
     *
     * @param  array{transaction_type_id: ?int, cashier_id: ?int, search: string}  $filters
     * @param  array{start_date: ?string, end_date: ?string, period_label: string}  $dateRange
     */
    private function buildTransactionsQuery(array $filters, array $dateRange): Builder
    {
        return Transaction::filterReport($filters, $dateRange);
    }

    /**
     * Query terpusat untuk Rekap Presensi (dipakai oleh tampilan web dan export).
     *
     * @param  array{cashier_id: ?int, search: string}  $filters
     * @param  array{start_date: ?string, end_date: ?string, period_label: string}  $dateRange
     */
    private function buildAttendanceQuery(array $filters, array $dateRange): Builder
    {
        return StaffAttendance::with('user')
            ->when($dateRange['start_date'] !== null, fn (Builder $q) => $q->whereDate('attendance_date', '>=', $dateRange['start_date']))
            ->when($dateRange['end_date'] !== null, fn (Builder $q) => $q->whereDate('attendance_date', '<=', $dateRange['end_date']))
            ->when($filters['cashier_id'] !== null, fn (Builder $q) => $q->where('user_id', $filters['cashier_id']))
            ->when($filters['search'] !== '', function (Builder $q) use ($filters) {
                $search = $filters['search'];
                $q->whereHas('user', function (Builder $uq) use ($search) {
                    $uq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('class_group', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('attendance_date')
            ->orderByDesc('id');
    }

    /**
     * Query terpusat untuk Rekap Harian EOD (dipakai oleh tampilan web dan export).
     *
     * @param  array{start_date: ?string, end_date: ?string, period_label: string}  $dateRange
     */
    private function buildEodQuery(string $verificationStatus, array $dateRange): Builder
    {
        return DailyRecap::with(['openedBy', 'recordedBy', 'verifiedBy'])
            ->when($dateRange['start_date'] !== null, fn (Builder $q) => $q->whereDate('recap_date', '>=', $dateRange['start_date']))
            ->when($dateRange['end_date'] !== null, fn (Builder $q) => $q->whereDate('recap_date', '<=', $dateRange['end_date']))
            ->when($verificationStatus === 'verified', fn (Builder $q) => $q->whereNotNull('verified_by'))
            ->when($verificationStatus === 'pending', fn (Builder $q) => $q->where('is_closed', true)->whereNull('verified_by'))
            ->orderByDesc('recap_date')
            ->orderByDesc('id');
    }

    /**
     * Susun metadata seragam untuk header file Excel dan PDF.
     *
     * @param  array<int, string>  $filterNotes
     * @return array<string, string>
     */
    private function formatExportMetadata(string $periodLabel, array $filterNotes, string $countLabel): array
    {
        return [
            'Periode' => $periodLabel,
            'Filter Aktif' => empty($filterNotes) ? 'Semua Data' : implode(' | ', $filterNotes),
            'Jumlah Data' => $countLabel,
            'Dicetak Oleh' => auth()->user()?->full_name ?? 'Administrator',
            'Waktu Cetak' => now()->format('d/m/Y H:i').' '.StaffAttendance::timezoneLabel(),
        ];
    }

    /**
     * @return Collection<int, Role>
     */
    private function availableRoles(): Collection
    {
        return Role::whereIn('name', self::ALLOWED_ROLES)
            ->orderBy('id')
            ->get();
    }

    private function allowedRoleRule(): Exists
    {
        return Rule::exists('roles', 'id')->whereIn('name', self::ALLOWED_ROLES);
    }

    private static function extractNisPrefix(?string $studentNumber): ?string
    {
        $trimmed = trim((string) $studentNumber);

        return strlen($trimmed) >= 3 ? substr($trimmed, 0, 3) : null;
    }

    /**
     * Memvalidasi daftar ID kasir terpilih untuk aksi massal nonaktif/hapus.
     *
     * @return array{ids?: array<int, int>, error?: RedirectResponse}
     */
    private function resolveSelectedCashiers(Request $request): array
    {
        $kasirRole = Role::where('name', 'Kasir')->first();
        if (! $kasirRole) {
            return ['error' => redirect()->route('admin.users')->with('error', 'Role Kasir tidak ditemukan di sistem.')];
        }

        $rawIds = $request->input('user_ids');
        if (! is_array($rawIds) || $rawIds === []) {
            return ['error' => redirect()->route('admin.users')->with('error', 'Pilih minimal satu akun Kasir terlebih dahulu.')];
        }

        $selectedIds = [];
        foreach ($rawIds as $rawId) {
            if (is_bool($rawId) || (! is_int($rawId) && ! (is_string($rawId) && ctype_digit($rawId)))) {
                return ['error' => redirect()->route('admin.users')->with('error', 'Pilihan akun Kasir tidak valid.')];
            }

            $intId = (int) $rawId;
            if ($intId <= 0) {
                return ['error' => redirect()->route('admin.users')->with('error', 'Pilihan akun Kasir tidak valid.')];
            }

            $selectedIds[$intId] = $intId;
        }
        $selectedIds = array_values($selectedIds);

        $resolvedIds = User::where('role_id', $kasirRole->id)
            ->where('id', '!=', auth()->id() ?? 0)
            ->whereIn('id', $selectedIds)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (count($resolvedIds) !== count($selectedIds)) {
            return ['error' => redirect()->route('admin.users')->with('error', 'Sebagian akun yang dipilih tidak valid atau bukan akun Kasir.')];
        }

        return ['ids' => $resolvedIds];
    }

    private function ensureCanDeleteUser(User $user): ?RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri demi keamanan sistem.');
        }

        $user->loadMissing('role');
        if ($user->role && $user->role->name === 'Admin') {
            $totalAdmin = User::whereRelation('role', 'name', 'Admin')->count();
            if ($totalAdmin <= 1) {
                return redirect()->route('admin.users')->with('error', 'Tidak dapat menghapus user ini karena merupakan satu-satunya Admin yang tersisa di sistem.');
            }
        }

        if ($user->hasOperationalHistory()) {
            return redirect()->route('admin.users')->with(
                'error',
                'User '.$user->full_name.' sudah memiliki histori transaksi, presensi, atau laporan sehingga tidak boleh dihapus permanen. Ubah status akun ke Nonaktif agar data audit tetap aman.'
            );
        }

        return null;
    }

    public function finance(Request $request, FinanceReportService $financeReport): View
    {
        $dateRange = $this->extractDateRange($request);
        $summary = $financeReport->summarizePeriod($dateRange['start_date'], $dateRange['end_date']);
        $breakdown = $financeReport->serviceBreakdown($dateRange['start_date'], $dateRange['end_date']);

        $mutationsBaseQuery = $this->buildMutationsQuery($dateRange);
        $mutations = (clone $mutationsBaseQuery)
            ->paginate(5, ['*'], 'mutations_page')
            ->withQueryString();

        $allPeriodMutations = (clone $mutationsBaseQuery)->get();
        $mutationSummary = [
            'count' => $allPeriodMutations->count(),
            'total_topup_bni' => round((float) $allPeriodMutations->where('type', BalanceMutation::TYPE_TOPUP_BNI)->sum('amount'), 2),
            'total_deposit_bni' => round((float) $allPeriodMutations->where('type', BalanceMutation::TYPE_DEPOSIT_CASH_TO_BNI)->sum('amount'), 2),
            'total_withdraw_bni' => round((float) $allPeriodMutations->where('type', BalanceMutation::TYPE_WITHDRAW_BNI_TO_CASH)->sum('amount'), 2),
            'total_add_cash' => round((float) $allPeriodMutations->where('type', BalanceMutation::TYPE_ADD_CASH)->sum('amount'), 2),
            'total_withdraw_cash' => round((float) $allPeriodMutations->where('type', BalanceMutation::TYPE_WITHDRAW_CASH)->sum('amount'), 2),
            'net_bni_delta' => round((float) $allPeriodMutations->sum('bni_delta'), 2),
            'net_cash_delta' => round((float) $allPeriodMutations->sum('cash_delta'), 2),
        ];

        $breakdownTotals = [
            'transactions_count' => (int) $breakdown->sum('transactions_count'),
            'total_amount' => round((float) $breakdown->sum('total_amount'), 2),
            'total_admin_fee' => round((float) $breakdown->sum('total_admin_fee'), 2),
            'total_agent_fee' => round((float) $breakdown->sum('total_agent_fee'), 2),
            'total_payment' => round((float) $breakdown->sum('total_payment'), 2),
            'profit' => round((float) $breakdown->sum('profit'), 2),
        ];

        $todayLiveBalances = DailyRecap::calculateSystemBalancesForDate(today());

        return view('admin.finance', [
            'summary' => $summary,
            'breakdown' => $breakdown,
            'breakdownTotals' => $breakdownTotals,
            'mutations' => $mutations,
            'mutationSummary' => $mutationSummary,
            'mutationTypes' => BalanceMutation::TYPES,
            'todayDate' => today()->toDateString(),
            'todayBniBalance' => $todayLiveBalances['system_bni_balance'],
            'todayCashBalance' => $todayLiveBalances['system_cash_amount'],
            'startDate' => $dateRange['start_date'],
            'endDate' => $dateRange['end_date'],
            'periodLabel' => $dateRange['period_label'],
        ]);
    }

    public function exportFinance(
        Request $request,
        string $format,
        FinanceReportService $financeReport,
        ReportExportService $exporter
    ): StreamedResponse|Response {
        $dateRange = $this->extractDateRange($request);
        $summary = $financeReport->summarizePeriod($dateRange['start_date'], $dateRange['end_date']);
        $breakdown = $financeReport->serviceBreakdown($dateRange['start_date'], $dateRange['end_date']);
        $mutations = $this->buildMutationsQuery($dateRange)->get();

        $filterNotes = [
            'Tarif Admin: Rp '.number_format($summary['total_admin_fee'], 0, ',', '.'),
            'Fee Agen: Rp '.number_format($summary['total_agent_fee'], 0, ',', '.'),
            'Margin Materai: Rp '.number_format($summary['materai_profit'], 0, ',', '.'),
            'Laba Bersih: Rp '.number_format($summary['net_profit'], 0, ',', '.'),
        ];

        $metadata = $this->formatExportMetadata(
            $dateRange['period_label'],
            $filterNotes,
            $breakdown->count().' jenis layanan / '.$summary['total_transactions'].' transaksi'
        );

        $dateSuffix = now()->format('Ymd_His');
        $filename = "laporan_keuangan_siap46_{$dateSuffix}";

        if ($format === 'excel') {
            $headers = [
                'No',
                'Nama Layanan',
                'Kode',
                'Jumlah Transaksi',
                'Porsi (%)',
                'Total Nominal (Rp)',
                'Tarif Admin (Rp)',
                'Fee Agen (Rp)',
                'Total Pembayaran (Rp)',
                'Estimasi Laba (Rp)',
            ];

            $rows = [];
            foreach ($breakdown as $idx => $item) {
                $rows[] = [
                    $idx + 1,
                    $item['name'],
                    $item['code'],
                    $item['transactions_count'],
                    number_format($item['share_pct'], 1, '.', ''),
                    (float) $item['total_amount'],
                    (float) $item['total_admin_fee'],
                    (float) $item['total_agent_fee'],
                    (float) $item['total_payment'],
                    (float) $item['profit'],
                ];
            }

            $totalRow = [
                '',
                'TOTAL KESELURUHAN',
                '-',
                $summary['total_transactions'],
                '100.0',
                (float) $breakdown->sum('total_amount'),
                (float) $breakdown->sum('total_admin_fee'),
                (float) $breakdown->sum('total_agent_fee'),
                (float) $breakdown->sum('total_payment'),
                (float) $summary['net_profit'],
            ];

            return $exporter->downloadExcel(
                "{$filename}.xlsx",
                'Laporan Keuangan & Pendapatan SIAP46',
                $metadata,
                $headers,
                $rows,
                [5, 6, 7, 8, 9],
                [0, 3],
                $totalRow
            );
        }

        return $exporter->downloadPdf(
            "{$filename}.pdf",
            'admin.exports.finance-pdf',
            [
                'reportTitle' => 'Laporan Keuangan & Pendapatan SIAP46',
                'metadata' => $metadata,
                'summary' => $summary,
                'breakdown' => $breakdown,
                'mutations' => $mutations,
            ],
            'landscape'
        );
    }

    public function storeMutation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mutation_date' => ['required', 'date'],
            'type' => ['required', 'string', Rule::in(array_keys(BalanceMutation::TYPES))],
            'amount' => ['required', 'numeric', 'min:1000'],
            'notes' => [
                Rule::requiredIf(fn (): bool => BalanceMutation::requiresNotes((string) $request->input('type'))),
                'nullable',
                'string',
                'max:255',
            ],
        ], [
            'mutation_date.required' => 'Tanggal mutasi wajib diisi.',
            'mutation_date.date' => 'Format tanggal mutasi tidak valid.',
            'type.required' => 'Jenis mutasi wajib dipilih.',
            'type.in' => 'Jenis mutasi yang dipilih tidak valid.',
            'amount.required' => 'Nominal mutasi wajib diisi.',
            'amount.numeric' => 'Nominal mutasi harus berupa angka.',
            'amount.min' => 'Nominal mutasi minimal Rp 1.000.',
            'notes.required' => 'Catatan wajib diisi untuk jenis mutasi ini.',
        ]);

        $mutationDate = Carbon::parse($validated['mutation_date']);
        if (DailyRecap::isLockedForDate($mutationDate)) {
            return back()->withErrors([
                'mutation_date' => 'Laporan EOD untuk tanggal '.$mutationDate->format('d/m/Y').' sudah diverifikasi Guru. Mutasi modal baru tidak dapat dicatat.',
            ])->withInput();
        }

        $amount = (float) $validated['amount'];
        $deltas = BalanceMutation::deltasFor($validated['type'], $amount);

        DB::transaction(function () use ($mutationDate, $validated, $amount, $deltas): void {
            $lockedRecap = DailyRecap::whereDate('recap_date', $mutationDate)
                ->lockForUpdate()
                ->first();

            BalanceMutation::ensureSufficientBalances($mutationDate, $deltas, $lockedRecap);

            BalanceMutation::create([
                'mutation_date' => $mutationDate->toDateString(),
                'type' => $validated['type'],
                'amount' => $amount,
                'bni_delta' => $deltas['bni_delta'],
                'cash_delta' => $deltas['cash_delta'],
                'user_id' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            if (abs($deltas['bni_delta']) > 0) {
                $this->recalculateDailyBniTrail($mutationDate);
            }
        });

        $label = BalanceMutation::TYPES[$validated['type']]['label'];

        DailyRecap::markNeedsEodUpdateForDate($mutationDate, [
            'action' => 'mutation_created',
            'title' => 'Mutasi: '.$label,
            'detail' => 'Rp '.number_format($amount, 0, ',', '.').(! empty($validated['notes']) ? ' • '.$validated['notes'] : ''),
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? 'Admin',
        ]);

        return redirect()->route('admin.finance')
            ->with('success', $label.' sebesar Rp '.number_format($amount, 0, ',', '.').' berhasil dicatat.');
    }

    public function destroyMutation(BalanceMutation $balanceMutation): RedirectResponse
    {
        $mutationDate = $balanceMutation->mutation_date
            ? Carbon::parse($balanceMutation->mutation_date)
            : today();

        if (DailyRecap::isLockedForDate($mutationDate)) {
            return redirect()->route('admin.finance')->with(
                'error',
                'Laporan EOD tanggal '.$mutationDate->format('d/m/Y').' sudah diverifikasi Guru sehingga mutasi modal tidak dapat dihapus.'
            );
        }

        $mutationTypeLabel = BalanceMutation::TYPES[$balanceMutation->type]['label'] ?? $balanceMutation->type;
        $mutationAmount = (float) $balanceMutation->amount;

        DB::transaction(function () use ($balanceMutation, $mutationDate): void {
            $bniDelta = (float) $balanceMutation->bni_delta;
            $balanceMutation->delete();

            if (abs($bniDelta) > 0) {
                $this->recalculateDailyBniTrail($mutationDate);
            }
        });

        DailyRecap::markNeedsEodUpdateForDate($mutationDate, [
            'action' => 'mutation_deleted',
            'title' => 'Hapus Mutasi: '.$mutationTypeLabel,
            'detail' => 'Rp '.number_format($mutationAmount, 0, ',', '.'),
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? 'Admin',
        ]);

        return redirect()->route('admin.finance')
            ->with('success', 'Catatan mutasi modal berhasil dihapus dan saldo harian telah direkalkulasi.');
    }

    public function stamps(Request $request): View
    {
        $dateRange = $this->extractDateRange($request);
        $movementType = $this->extractStampMovementType($request);

        $baseQuery = $this->buildStampsQuery($movementType, $dateRange);
        $records = (clone $baseQuery)->paginate(20)->withQueryString();
        $summaryRecords = (clone $baseQuery)->get();

        $currentStock = (int) (StampDutyRecord::latest('id')->value('remaining_stock') ?? 0);
        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);

        $totalPurchased = (int) $summaryRecords->sum('quantity_purchased');
        $totalSold = (int) $summaryRecords->sum('quantity_sold');
        $totalRestockCost = round((float) $summaryRecords->where('quantity_purchased', '>', 0)->sum('amount'), 2);
        $totalSaleRevenue = round((float) $summaryRecords->where('quantity_sold', '>', 0)->sum('amount'), 2);
        $estimatedProfit = round($totalSaleRevenue - ($totalSold * $stampCostPrice), 2);

        return view('admin.stamps', [
            'records' => $records,
            'currentStock' => $currentStock,
            'stampCostPrice' => $stampCostPrice,
            'stampSellingPrice' => $stampSellingPrice,
            'totalPurchased' => $totalPurchased,
            'totalSold' => $totalSold,
            'totalRestockCost' => $totalRestockCost,
            'totalSaleRevenue' => $totalSaleRevenue,
            'estimatedProfit' => $estimatedProfit,
            'movementType' => $movementType,
            'startDate' => $dateRange['start_date'],
            'endDate' => $dateRange['end_date'],
            'periodLabel' => $dateRange['period_label'],
        ]);
    }

    public function exportStamps(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        $dateRange = $this->extractDateRange($request);
        $movementType = $this->extractStampMovementType($request);
        $records = $this->buildStampsQuery($movementType, $dateRange)->get();

        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $totalPurchased = (int) $records->sum('quantity_purchased');
        $totalSold = (int) $records->sum('quantity_sold');
        $totalRestockCost = round((float) $records->where('quantity_purchased', '>', 0)->sum('amount'), 2);
        $totalSaleRevenue = round((float) $records->where('quantity_sold', '>', 0)->sum('amount'), 2);
        $estimatedProfit = round($totalSaleRevenue - ($totalSold * $stampCostPrice), 2);

        $movementLabel = match ($movementType) {
            'restock' => 'Restock Masuk',
            'sale' => 'Penjualan Keluar',
            'adjustment' => 'Penyesuaian / Batal',
            default => 'Semua Mutasi',
        };

        $metadata = $this->formatExportMetadata(
            $dateRange['period_label'],
            ['Jenis Pergerakan: '.$movementLabel],
            $records->count().' catatan'
        );

        $dateSuffix = now()->format('Ymd_His');
        $filename = "audit_stok_materai_siap46_{$dateSuffix}";

        if ($format === 'excel') {
            $headers = [
                'No',
                'Tanggal',
                'Jenis Mutasi',
                'Masuk (Pcs)',
                'Keluar (Pcs)',
                'Sisa Stok (Pcs)',
                'Nominal (Rp)',
                'Petugas',
                'Keterangan',
            ];

            $rows = [];
            foreach ($records as $idx => $rec) {
                $kind = $this->resolveStampMovementLabel($rec);
                $rows[] = [
                    $idx + 1,
                    $rec->record_date?->format('d/m/Y') ?? '-',
                    $kind,
                    (int) $rec->quantity_purchased,
                    (int) $rec->quantity_sold,
                    (int) $rec->remaining_stock,
                    (float) $rec->amount,
                    $rec->cashier?->full_name ?? 'Sistem',
                    $rec->notes ?? '-',
                ];
            }

            $totalRow = [
                '',
                'TOTAL',
                '-',
                $totalPurchased,
                $totalSold,
                (int) (StampDutyRecord::latest('id')->value('remaining_stock') ?? 0),
                $totalSaleRevenue,
                '-',
                'Modal Restock: Rp '.number_format($totalRestockCost, 0, ',', '.'),
            ];

            return $exporter->downloadExcel(
                "{$filename}.xlsx",
                'Laporan Audit Stok & Mutasi Materai SIAP46',
                $metadata,
                $headers,
                $rows,
                [6],
                [0, 3, 4, 5],
                $totalRow
            );
        }

        return $exporter->downloadPdf(
            "{$filename}.pdf",
            'admin.exports.stamps-pdf',
            [
                'reportTitle' => 'Laporan Audit Stok & Mutasi Materai SIAP46',
                'metadata' => $metadata,
                'records' => $records,
                'currentStock' => (int) (StampDutyRecord::latest('id')->value('remaining_stock') ?? 0),
                'totalPurchased' => $totalPurchased,
                'totalSold' => $totalSold,
                'totalRestockCost' => $totalRestockCost,
                'totalSaleRevenue' => $totalSaleRevenue,
                'estimatedProfit' => $estimatedProfit,
            ],
            'landscape'
        );
    }

    public function customers(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $selectedTypeId = $request->filled('transaction_type_id') ? (int) $request->query('transaction_type_id') : null;
        $defaultFilter = trim((string) $request->query('is_default', ''));

        $customers = Customer::with(['transactionType', 'editor'])
            ->withCount('transactions')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $q) use ($search): void {
                    $q->where('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_identifier', 'like', "%{$search}%");
                });
            })
            ->when($selectedTypeId !== null, fn (Builder $q) => $q->where('transaction_type_id', $selectedTypeId))
            ->when($defaultFilter === '1', fn (Builder $q) => $q->where('is_default', true))
            ->when($defaultFilter === '0', fn (Builder $q) => $q->where('is_default', false))
            ->orderByDesc('is_default')
            ->orderBy('customer_name')
            ->paginate(20)
            ->withQueryString();

        $transactionTypes = TransactionType::orderBy('name')->get(['id', 'name', 'code']);

        return view('admin.customers', compact(
            'customers',
            'transactionTypes',
            'search',
            'selectedTypeId',
            'defaultFilter'
        ));
    }

    public function updateCustomer(Request $request, Customer $customer): RedirectResponse
    {
        $customer->loadMissing('transactionType');

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_identifier' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ], [
            'customer_name.required' => 'Nama nasabah wajib diisi.',
            'customer_identifier.required' => 'Nomor / ID identitas nasabah wajib diisi.',
        ]);

        $customerName = trim($validated['customer_name']);
        $customerIdent = trim($validated['customer_identifier']);

        if ($customer->transactionType?->isSpp() && ! str_starts_with($customerIdent, '98844565')) {
            $customerIdent = '98844565'.$customerIdent;
        }

        $duplicateExists = Customer::where('transaction_type_id', $customer->transaction_type_id)
            ->where('customer_identifier', $customerIdent)
            ->where('id', '!=', $customer->id)
            ->exists();

        if ($duplicateExists) {
            return back()->withErrors([
                'customer_identifier' => "Nomor identitas {$customerIdent} sudah terdaftar pada layanan {$customer->transactionType?->name}.",
            ])->withInput();
        }

        $isDefault = $request->boolean('is_default');

        DB::transaction(function () use ($customer, $customerName, $customerIdent, $isDefault): void {
            if ($isDefault) {
                Customer::where('transaction_type_id', $customer->transaction_type_id)
                    ->where('id', '!=', $customer->id)
                    ->whereRaw('LOWER(customer_name) = ?', [strtolower($customerName)])
                    ->update(['is_default' => false]);
            }

            $customer->update([
                'customer_name' => $customerName,
                'customer_identifier' => $customerIdent,
                'is_default' => $isDefault,
                'last_edited_by' => auth()->id(),
            ]);
        });

        return redirect()->route('admin.customers')
            ->with('success', 'Data nasabah '.$customerName.' berhasil diperbarui.');
    }

    public function destroyCustomer(Customer $customer): RedirectResponse
    {
        if ($customer->transactions()->exists()) {
            return redirect()->route('admin.customers')->with(
                'error',
                "Nasabah {$customer->customer_name} ({$customer->customer_identifier}) tidak dapat dihapus karena masih memiliki riwayat transaksi terkait."
            );
        }

        $name = $customer->customer_name;
        $customer->delete();

        return redirect()->route('admin.customers')
            ->with('success', "Data nasabah {$name} berhasil dihapus.");
    }

    public function showPasswordForm(): View
    {
        return view('admin.password');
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

        return redirect()->route('admin.password')
            ->with('success', 'Password akun Anda berhasil diperbarui!');
    }

    /**
     * Rekalkulasi berantai bni_balance_after transaksi dan saldo BNI recap pada tanggal tertentu,
     * dengan menyisipkan mutasi modal secara kronologis.
     */
    private function recalculateDailyBniTrail(Carbon $date, ?float $startingBalance = null): void
    {
        $recap = DailyRecap::whereDate('recap_date', $date)->first();
        if ($startingBalance === null && $recap && $recap->opening_bni_balance !== null) {
            $startingBalance = (float) $recap->opening_bni_balance;
        }

        if ($startingBalance === null) {
            $firstTrackedTx = Transaction::with('transactionType')
                ->whereDate('transaction_date', $date)
                ->whereNotNull('bni_balance_after')
                ->orderBy('created_at')
                ->orderBy('id')
                ->first();

            if ($firstTrackedTx) {
                $firstType = $firstTrackedTx->transactionType;
                if ($firstType?->isMaterai()) {
                    $startingBalance = (float) $firstTrackedTx->bni_balance_after;
                } elseif ($firstType?->isTarikTunai()) {
                    $startingBalance = (float) $firstTrackedTx->bni_balance_after - (float) $firstTrackedTx->amount;
                } else {
                    $startingBalance = (float) $firstTrackedTx->bni_balance_after + (float) $firstTrackedTx->amount;
                }
            }
        }

        if ($startingBalance === null) {
            return;
        }

        $remainingTxs = Transaction::with('transactionType')
            ->whereDate('transaction_date', $date)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $mutations = BalanceMutation::whereDate('mutation_date', $date)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $events = collect();
        foreach ($remainingTxs as $tx) {
            $events->push([
                'kind' => 'tx',
                'sort_ts' => $tx->created_at?->getTimestamp() ?? 0,
                'sort_order' => 0,
                'id' => $tx->id,
                'model' => $tx,
            ]);
        }

        foreach ($mutations as $mut) {
            $events->push([
                'kind' => 'mut',
                'sort_ts' => $mut->created_at?->getTimestamp() ?? 0,
                'sort_order' => 1,
                'id' => $mut->id,
                'model' => $mut,
            ]);
        }

        $sortedEvents = $events->sort(function (array $a, array $b): int {
            if ($a['sort_ts'] !== $b['sort_ts']) {
                return $a['sort_ts'] <=> $b['sort_ts'];
            }

            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }

            return $a['id'] <=> $b['id'];
        });

        $runningBalance = $startingBalance;
        foreach ($sortedEvents as $event) {
            if ($event['kind'] === 'mut') {
                /** @var BalanceMutation $mut */
                $mut = $event['model'];
                $runningBalance += (float) $mut->bni_delta;

                continue;
            }

            /** @var Transaction $remainingTx */
            $remainingTx = $event['model'];
            if ($remainingTx->bni_balance_after === null && ! ($recap && $recap->opening_bni_balance !== null)) {
                continue;
            }

            $type = $remainingTx->transactionType;
            $txIsMaterai = $type?->isMaterai() ?? false;
            $txIsTarik = $type?->isTarikTunai() ?? false;

            if (! $txIsMaterai) {
                $runningBalance = $txIsTarik
                    ? $runningBalance + (float) $remainingTx->amount
                    : $runningBalance - (float) $remainingTx->amount;
            }

            if ((float) $remainingTx->bni_balance_after !== $runningBalance) {
                $remainingTx->update(['bni_balance_after' => $runningBalance]);
            }
        }

        if ($recap && ! $recap->is_closed) {
            $recap->update(['bni_balance_remaining' => $runningBalance]);
        }
    }

    /**
     * @param  array{start_date: ?string, end_date: ?string, period_label: string}  $dateRange
     */
    private function buildMutationsQuery(array $dateRange): Builder
    {
        return BalanceMutation::with('user')
            ->when($dateRange['start_date'] !== null, fn (Builder $q) => $q->whereDate('mutation_date', '>=', $dateRange['start_date']))
            ->when($dateRange['end_date'] !== null, fn (Builder $q) => $q->whereDate('mutation_date', '<=', $dateRange['end_date']))
            ->orderByDesc('mutation_date')
            ->orderByDesc('id');
    }

    private function extractStampMovementType(Request $request): string
    {
        $movement = strtolower(trim((string) $request->query('movement_type', 'all')));

        return in_array($movement, ['all', 'restock', 'sale', 'adjustment'], true) ? $movement : 'all';
    }

    /**
     * @param  array{start_date: ?string, end_date: ?string, period_label: string}  $dateRange
     */
    private function buildStampsQuery(string $movementType, array $dateRange): Builder
    {
        return StampDutyRecord::with('cashier')
            ->when($dateRange['start_date'] !== null, fn (Builder $q) => $q->whereDate('record_date', '>=', $dateRange['start_date']))
            ->when($dateRange['end_date'] !== null, fn (Builder $q) => $q->whereDate('record_date', '<=', $dateRange['end_date']))
            ->when($movementType === 'restock', fn (Builder $q) => $q->where('quantity_purchased', '>', 0))
            ->when($movementType === 'sale', fn (Builder $q) => $q->where('quantity_sold', '>', 0))
            ->when($movementType === 'adjustment', function (Builder $q): void {
                $q->where('quantity_purchased', '=', 0)
                    ->where('quantity_sold', '=', 0);
            })
            ->orderByDesc('record_date')
            ->orderByDesc('id');
    }

    private function resolveStampMovementLabel(StampDutyRecord $record): string
    {
        if ((int) $record->quantity_purchased > 0) {
            return 'Restock Masuk';
        }

        if ((int) $record->quantity_sold > 0) {
            return 'Penjualan';
        }

        return 'Penyesuaian / Batal';
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BalanceMutation;
use App\Models\DailyRecap;
use App\Models\Transaction;
use App\Services\BniTrailService;
use App\Services\FinanceReportService;
use App\Services\ReportExportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class FinanceController extends Controller
{
    public function finance(Request $request, FinanceReportService $financeReport): View|JsonResponse
    {
        $dateRange = Transaction::extractReportDateRange($request);

        if ($request->ajax()) {
            if ($request->query('table') === 'mutations') {
                $mutationsQuery = $this->buildMutationsQuery($dateRange);

                return DataTables::eloquent($mutationsQuery)
                    ->addColumn('formatted_date', static fn (BalanceMutation $mut): string => $mut->mutation_date?->format('d/m/Y') ?? '-')
                    ->addColumn('type_info', static function (BalanceMutation $mut): string {
                        $notes = $mut->notes ? '<span class="text-xs text-gray-400 dark:text-zinc-500">'.e($mut->notes).'</span>' : '';

                        return '<span class="font-medium text-gray-800 dark:text-zinc-100 block">'.e($mut->typeLabel()).'</span>'.$notes;
                    })
                    ->addColumn('bni_delta_label', static function (BalanceMutation $mut): string {
                        $cls = $mut->bni_delta > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($mut->bni_delta < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-400 dark:text-zinc-500');
                        $prefix = $mut->bni_delta > 0 ? '+' : '';

                        return '<span class="'.$cls.'">'.$prefix.'Rp '.number_format((float) $mut->bni_delta, 0, ',', '.').'</span>';
                    })
                    ->addColumn('cash_delta_label', static function (BalanceMutation $mut): string {
                        $cls = $mut->cash_delta > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($mut->cash_delta < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-400 dark:text-zinc-500');
                        $prefix = $mut->cash_delta > 0 ? '+' : '';

                        return '<span class="'.$cls.'">'.$prefix.'Rp '.number_format((float) $mut->cash_delta, 0, ',', '.').'</span>';
                    })
                    ->addColumn('staff_name', static fn (BalanceMutation $mut): string => e($mut->user?->full_name ?? '-'))
                    ->addColumn('action', static function (BalanceMutation $mut): string {
                        return '<form method="POST" action="'.route('admin.mutations.destroy', $mut->id).'" onsubmit="return confirm(\'Hapus catatan mutasi modal ini? Saldo harian akan otomatis dihitung ulang.\')">'
                            .csrf_field().method_field('DELETE')
                            .'<button type="submit" class="text-xs font-medium text-red-600 dark:text-red-400 hover:underline cursor-pointer">Hapus</button>'
                            .'</form>';
                    })
                    ->rawColumns(['type_info', 'bni_delta_label', 'cash_delta_label', 'action'])
                    ->toJson();
            }

            $breakdown = $financeReport->serviceBreakdown($dateRange['start_date'], $dateRange['end_date']);

            return DataTables::collection($breakdown)
                ->addColumn('formatted_count', static fn (array $item): string => number_format($item['transactions_count'], 0, ',', '.'))
                ->addColumn('formatted_share', static fn (array $item): string => number_format($item['share_pct'], 1).'%')
                ->addColumn('formatted_amount', static fn (array $item): string => 'Rp '.number_format($item['total_amount'], 0, ',', '.'))
                ->addColumn('formatted_admin_fee', static fn (array $item): string => 'Rp '.number_format($item['total_admin_fee'], 0, ',', '.'))
                ->addColumn('formatted_agent_fee', static fn (array $item): string => 'Rp '.number_format($item['total_agent_fee'], 0, ',', '.'))
                ->addColumn('formatted_payment', static fn (array $item): string => 'Rp '.number_format($item['total_payment'], 0, ',', '.'))
                ->addColumn('formatted_profit', static fn (array $item): string => 'Rp '.number_format($item['profit'], 0, ',', '.'))
                ->toJson();
        }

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
        $dateRange = Transaction::extractReportDateRange($request);
        $summary = $financeReport->summarizePeriod($dateRange['start_date'], $dateRange['end_date']);
        $breakdown = $financeReport->serviceBreakdown($dateRange['start_date'], $dateRange['end_date']);
        $mutations = $this->buildMutationsQuery($dateRange)->get();

        $filterNotes = [
            'Tarif Admin: Rp '.number_format($summary['total_admin_fee'], 0, ',', '.'),
            'Fee Agen: Rp '.number_format($summary['total_agent_fee'], 0, ',', '.'),
            'Margin Materai: Rp '.number_format($summary['materai_profit'], 0, ',', '.'),
            'Laba Bersih: Rp '.number_format($summary['net_profit'], 0, ',', '.'),
        ];

        $metadata = $exporter->buildMetadata(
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

    public function storeMutation(Request $request, BniTrailService $bniTrail): RedirectResponse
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
        $amount = (float) $validated['amount'];
        $deltas = BalanceMutation::deltasFor($validated['type'], $amount);

        DB::transaction(function () use ($mutationDate, $validated, $amount, $deltas, $bniTrail): void {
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
                $bniTrail->recalculateForDate($mutationDate);
            }

            $this->syncVerifiedRecapSystemBalances($mutationDate, $lockedRecap);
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

    public function destroyMutation(BalanceMutation $balanceMutation, BniTrailService $bniTrail): RedirectResponse
    {
        $mutationDate = $balanceMutation->mutation_date
            ? Carbon::parse($balanceMutation->mutation_date)
            : today();

        $mutationTypeLabel = BalanceMutation::TYPES[$balanceMutation->type]['label'] ?? $balanceMutation->type;
        $mutationAmount = (float) $balanceMutation->amount;

        DB::transaction(function () use ($balanceMutation, $mutationDate, $bniTrail): void {
            $bniDelta = (float) $balanceMutation->bni_delta;
            $balanceMutation->delete();

            if (abs($bniDelta) > 0) {
                $bniTrail->recalculateForDate($mutationDate);
            }

            $lockedRecap = DailyRecap::whereDate('recap_date', $mutationDate)
                ->lockForUpdate()
                ->first();
            $this->syncVerifiedRecapSystemBalances($mutationDate, $lockedRecap);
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

    /**
     * Perbarui snapshot saldo sistem pada rekap yang sudah diverifikasi guru
     * saat Admin menambah atau menghapus mutasi modal di tanggal tersebut.
     */
    private function syncVerifiedRecapSystemBalances(Carbon $mutationDate, ?DailyRecap $recap): void
    {
        if (! $recap || ! $recap->is_closed || $recap->verified_by === null) {
            return;
        }

        $updatedBalances = DailyRecap::calculateSystemBalancesForDate($mutationDate, $recap);
        $recap->update([
            'system_bni_balance' => $updatedBalances['system_bni_balance'],
            'system_cash_amount' => $updatedBalances['system_cash_amount'],
            'admin_adjusted_after_eod' => true,
        ]);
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
}

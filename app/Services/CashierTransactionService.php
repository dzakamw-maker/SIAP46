<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Models\TransactionType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service inti untuk memproses transaksi kasir (validasi stok/saldo, kalkulasi biaya, hingga tutup buku).
 */
class CashierTransactionService
{
    /**
     * Memproses transaksi kasir secara atomik: hitung biaya/materai, validasi stok & saldo BNI,
     * upsert data nasabah, simpan transaksi, dan tandai perlu update EOD.
     *
     * @param  array<string, mixed>  $validated
     * @return array{ok: bool, errorField?: string, errorMessage?: string, transaction?: Transaction, customer?: Customer, txNumber?: int}
     */
    public function process(TransactionType $type, array $validated, array $options = []): array
    {
        // Siapkan stok materai & tarif dasar sebelum membedakan alur materai vs layanan reguler
        $isMaterai = $type->isMaterai();
        $isSpp = $type->isSpp();

        $stampsStock = (int) (StampDutyRecord::latest('id')->value('remaining_stock') ?? 0);
        $stampPrice = (float) Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $quantityPurchased = 1;

        // Validasi stok materai dan hitung nominal transaksi sesuai jenis layanan
        if ($isMaterai) {
            $hasStampQty = ! empty($options['has_stamp_quantity']);
            $hasAmount = ! empty($options['has_amount']);
            $quantityPurchased = $hasStampQty ? (int) $validated['stamp_quantity'] : 1;

            // Tolak jika stok materai kosong atau kurang dari jumlah yang dibeli
            if ($stampsStock <= 0) {
                return [
                    'ok' => false,
                    'errorField' => 'transaction_type_id',
                    'errorMessage' => 'Stok materai habis! Transaksi tidak dapat diproses.',
                ];
            }

            if ($stampsStock < $quantityPurchased) {
                return [
                    'ok' => false,
                    'errorField' => 'stamp_quantity',
                    'errorMessage' => "Stok materai tidak mencukupi! Sisa stok: {$stampsStock} pcs.",
                ];
            }

            $amount = $hasAmount && ! $hasStampQty
                ? (float) $validated['amount']
                : (float) ($quantityPurchased * $stampPrice);
            $adminFee = 0.0;
            $agentFee = 0.0;
        } else {
            $amount = (float) $validated['amount'];
            $adminFee = (float) ($type->default_admin_fee ?? 0);
            $agentFee = (float) ($type->default_agent_fee ?? 0);
        }

        $customerName = trim((string) $validated['customer_name']);
        $customerIdent = trim((string) ($validated['customer_identifier'] ?? ''));

        // Pembayaran SPP sekolah wajib diawali kode institusi 98844565
        if ($isSpp && $customerIdent !== '' && ! str_starts_with($customerIdent, '98844565')) {
            $customerIdent = '98844565'.$customerIdent;
        }

        // Transaksi materai tidak mewajibkan nomor identitas nasabah, buat kode unik otomatis jika kosong
        if ($isMaterai && $customerIdent === '') {
            $customerIdent = 'MTR-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
        }

        // Cari apakah nasabah sudah punya identitas default pada layanan ini
        $existingDefault = Customer::where('transaction_type_id', $type->id)
            ->where('is_default', true)
            ->where(function ($q) use ($customerName): void {
                $q->whereRaw('LOWER(customer_name) = ?', [strtolower($customerName)])
                    ->orWhere('customer_name', $customerName);
            })
            ->first();

        $shouldBeDefault = $this->resolveIsDefault(
            $isMaterai,
            $options['is_default'] ?? null,
            $existingDefault,
            $customerIdent
        );

        // Pada Tarik Tunai, uang yang dibayar nasabah di loket hanyalah biaya admin (pokoknya cair dari laci ke nasabah)
        $totalPayment = $amount + $adminFee;
        $dueAmount = $type->isTarikTunai() ? $adminFee : $totalPayment;
        // Validasi uang tunai yang diterima tidak kurang dari tagihan, lalu hitung kembalian
        $cashReceived = isset($validated['cash_received']) && $validated['cash_received'] !== ''
            ? (float) $validated['cash_received']
            : $dueAmount;

        if ($cashReceived < $dueAmount) {
            return [
                'ok' => false,
                'errorField' => 'cash_received',
                'errorMessage' => 'Uang diterima kurang dari tagihan (Rp '.number_format($dueAmount, 0, ',', '.').').',
            ];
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
            // Kunci baris rekap hari ini dan nomor urut transaksi untuk mencegah race condition antar kasir
            $todayRecap = DailyRecap::whereDate('recap_date', today())
                ->lockForUpdate()
                ->first();

            // Hitung estimasi saldo BNI setelah transaksi dan batalkan jika saldo BNI akan minus
            $currentBniBalance = $this->resolveCurrentBniBalance($todayRecap);
            $isTarikTunai = $type->isTarikTunai();

            $bniBalanceAfter = null;
            if ($currentBniBalance !== null) {
                // Validasi stok materai dan hitung nominal transaksi sesuai jenis layanan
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

            // Simpan atau perbarui data nasabah serta catat transaksi dengan nomor urut baru
            if (! $isMaterai && $shouldBeDefault && $existingDefault && $existingDefault->customer_identifier !== $customerIdent) {
                $existingDefault->update(['is_default' => false]);
            }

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

            // Validasi stok materai dan hitung nominal transaksi sesuai jenis layanan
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
            return [
                'ok' => false,
                'errorField' => 'amount',
                'errorMessage' => 'Saldo BNI tidak mencukupi (tersisa Rp '.number_format($insufficientBniBalance, 0, ',', '.').'). Silakan lakukan top-up BNI atau catat mutasi masuk terlebih dahulu.',
            ];
        }

        // Tandai EOD hari ini perlu diperbarui jika kasir sudah sempat menutup buku sebelumnya
        DailyRecap::markNeedsEodUpdateForDate(today(), [
            'action' => 'transaction_created',
            'title' => 'Transaksi Baru #'.$txNumber,
            'detail' => $type->name.' • Rp '.number_format((float) ($createdTransaction?->amount ?? $amount), 0, ',', '.').' ('.$createdCustomer->customer_name.')',
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? 'Kasir',
        ]);

        return [
            'ok' => true,
            'transaction' => $createdTransaction,
            'customer' => $createdCustomer,
            'txNumber' => $txNumber,
        ];
    }

    /**
     * Tentukan apakah nomor rekening/identitas nasabah harus disimpan sebagai default.
     */
    private function resolveIsDefault(bool $isMaterai, mixed $isDefaultInput, ?Customer $existingDefault, string $customerIdent): bool
    {
        // Validasi stok materai dan hitung nominal transaksi sesuai jenis layanan
        if ($isMaterai) {
            return false;
        }

        if ($isDefaultInput === '1' || $isDefaultInput === 1 || $isDefaultInput === true) {
            return true;
        }

        if ($isDefaultInput === '0' || $isDefaultInput === 0 || $isDefaultInput === false) {
            return false;
        }

        return $existingDefault !== null && $existingDefault->customer_identifier === $customerIdent;
    }

    /**
     * Ambil saldo BNI terkini dari kalkulasi rekap hari ini atau transaksi terakhir yang tercatat.
     */
    private function resolveCurrentBniBalance(?DailyRecap $todayRecap): ?float
    {
        if ($todayRecap && $todayRecap->opening_bni_balance !== null) {
            return DailyRecap::calculateSystemBalancesForDate(today(), $todayRecap)['system_bni_balance'];
        }

        $latestTxToday = Transaction::whereDate('transaction_date', today())
            ->whereNotNull('bni_balance_after')
            ->latest('id')
            ->first();

        return $latestTxToday ? (float) $latestTxToday->bni_balance_after : null;
    }
}

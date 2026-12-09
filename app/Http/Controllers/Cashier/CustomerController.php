<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\TransactionType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller endpoint JSON untuk pencarian nasabah dan pengecekan nomor identitas default di form kasir.
 */
class CustomerController extends Controller
{
    /**
     * Cari daftar nasabah default berdasarkan jenis transaksi dan kata kunci nama/identitas.
     */
    public function searchCustomers(Request $request): JsonResponse
    {
        $typeId = $request->query('transaction_type_id');
        $search = trim((string) $request->query('q', ''));

        // Kembalikan array kosong jika jenis layanan belum dipilih atau kata kunci kosong
        if (! $typeId || $search === '') {
            return response()->json([]);
        }

        // Cari hanya nasabah yang ditandai default pada layanan terkait
        $query = Customer::where('transaction_type_id', $typeId)
            ->where('is_default', true)
            ->where(function ($q) use ($search): void {
                $q->where('customer_identifier', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });

        // Ambil maksimal 10 nasabah default terbaru yang cocok untuk autocomplete
        $customers = $query->latest('updated_at')
            ->limit(10)
            ->get(['id', 'customer_identifier', 'customer_name', 'is_default']);

        return response()->json($customers);
    }

    /**
     * Periksa apakah nama nasabah sudah memiliki nomor rekening/identitas default pada layanan terpilih.
     */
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

        // Normalisasi prefiks kode institusi SPP sebelum membandingkan dengan identitas default
        $selectedType = TransactionType::find($typeId);
        $isSpp = $selectedType?->isSpp() ?? false;

        if ($isSpp && $identifier !== '' && ! str_starts_with($identifier, '98844565')) {
            $identifier = '98844565'.$identifier;
        }

        $defaultCustomer = Customer::where('transaction_type_id', $typeId)
            ->where('is_default', true)
            ->where(function ($q) use ($name): void {
                $q->whereRaw('LOWER(customer_name) = ?', [strtolower($name)])
                    ->orWhere('customer_name', $name);
            })
            ->first();

        // Kembalikan info apakah nama nasabah sudah punya identitas default yang cocok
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
}

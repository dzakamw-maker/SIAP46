<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DummyDataSeeder extends Seeder
{
    /**
     * Daftar jenis transaksi standar yang dipastikan tersedia tanpa menghapus data eksisting.
     *
     * @var array<string, string>
     */
    private const DEFAULT_TRANSACTION_TYPES = [
        'setor_tunai_bni' => 'Setor Tunai BNI',
        'setor_tunai_antar_bank' => 'Setor Tunai Antar Bank',
        'pulsa_indosat' => 'PULSA- INDOSAT',
        'pulsa_tsel' => 'PULSA-TSEL',
        'pulsa_xl' => 'PULSA-XL',
        'pulsa_3' => 'PULSA- 3',
        'pln_prepaid' => 'PLN- PREPAID',
        'pln' => 'PLN',
        'bpjs' => 'BPJS',
        'topup_gopay' => 'TOPUP- GOPAY',
        'topup_spay' => 'TOPUP- SPAY',
        'topup_dana' => 'TOPUP-DANA',
        'telkom' => 'TELKOM',
        'pdam' => 'PDAM',
        'tarik_tunai' => 'Tarik Tunai',
        'tagihan_telepon' => 'Tagihan Telepon',
        'materai' => 'Materai',
        'bayar_spp' => 'Bayar SPP',
    ];

    /**
     * Jalankan pengisian data dummy operasional selama 20 hari terakhir tanpa mengubah users/roles.
     */
    public function run(): void
    {
        $users = $this->resolveExistingUsers();
        $kasirPool = $users['kasir_pool'];
        $todayKasirs = $users['today_kasirs'];
        $adminUser = $users['admin'];

        $types = $this->resolveTransactionTypes();
        $stampSellPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);

        DB::transaction(function () use (
            $kasirPool,
            $todayKasirs,
            $adminUser,
            $types,
            $stampSellPrice,
            $stampCostPrice
        ): void {
            $this->clearOperationalTables();

            $customers = $this->seedCustomers($types, $kasirPool[0]);
            $schedule = $this->buildDailySchedule($kasirPool, $todayKasirs);

            $runningBni = 15000000.0;
            $runningStampStock = 0;

            foreach ($schedule as $dayPlan) {
                $daysAgo = $dayPlan['days_ago'];
                $date = Carbon::today()->subDays($daysAgo);
                $dateString = $date->toDateString();

                if ($dayPlan['restock'] !== null) {
                    $restock = $dayPlan['restock'];
                    $runningStampStock += $restock['quantity'];

                    StampDutyRecord::create([
                        'record_date' => $dateString,
                        'quantity_sold' => 0,
                        'quantity_purchased' => $restock['quantity'],
                        'remaining_stock' => $runningStampStock,
                        'amount' => $restock['quantity'] * $stampCostPrice,
                        'cashier_id' => $restock['cashier']->id,
                        'notes' => $restock['notes'],
                        'created_at' => $date->copy()->setTime(7, 45),
                        'updated_at' => $date->copy()->setTime(7, 45),
                    ]);
                }

                $isOpenToday = (bool) ($dayPlan['is_open_today'] ?? false);
                $uniqueAttendances = [];
                foreach ($dayPlan['attendances'] as $att) {
                    $uid = $att['user']->id;
                    if (! isset($uniqueAttendances[$uid])) {
                        $uniqueAttendances[$uid] = $att;
                    }
                }
                $attendanceCount = count($uniqueAttendances);

                foreach ($uniqueAttendances as $att) {
                    $checkedInAt = $date->copy()->setTime($att['hour'], $att['minute']);
                    $checkedOutAt = null;
                    if (! $isOpenToday) {
                        $checkedOutAt = ($attendanceCount > 1 && $att['hour'] < 11)
                            ? $date->copy()->setTime(12, 30)
                            : $date->copy()->setTime(16, 5);
                    }

                    StaffAttendance::updateOrCreate(
                        [
                            'attendance_date' => $dateString,
                            'user_id' => $att['user']->id,
                        ],
                        [
                            'checked_in_at' => $checkedInAt,
                            'checked_out_at' => $checkedOutAt,
                            'student_note' => $att['student_note'],
                            'teacher_note' => $att['teacher_note'],
                            'created_at' => $checkedInAt,
                            'updated_at' => $checkedOutAt ?? $checkedInAt,
                        ]
                    );
                }

                $openingBni = $runningBni;
                $openingCash = (float) $dayPlan['opening_cash'];
                $cashInSystem = $openingCash;
                $txNumber = 1;

                foreach ($dayPlan['transactions'] as $txSpec) {
                    $type = $types[$txSpec['type']];
                    $customer = $customers[$txSpec['customer']];
                    $classification = $this->classifyTransactionType($type);

                    $stampQty = (int) ($txSpec['stamp_quantity'] ?? 1);
                    $amount = $classification['is_materai']
                        ? (float) ($stampQty * $stampSellPrice)
                        : (float) $txSpec['amount'];
                    $adminFee = $classification['is_materai'] ? 0.0 : (float) $txSpec['admin_fee'];
                    $totalPayment = $amount + $adminFee;

                    if ($classification['is_materai']) {
                        $runningStampStock = max(0, $runningStampStock - $stampQty);
                    } elseif ($classification['is_tarik']) {
                        $runningBni += $amount;
                    } else {
                        $runningBni -= $amount;
                    }

                    if ($classification['is_tarik']) {
                        $cashInSystem += ($adminFee - $amount);
                    } else {
                        $cashInSystem += $totalPayment;
                    }

                    $txTimestamp = $date->copy()->setTime($txSpec['hour'], $txSpec['minute']);

                    Transaction::create([
                        'transaction_number' => $txNumber,
                        'transaction_date' => $dateString,
                        'transaction_type_id' => $type->id,
                        'customer_id' => $customer->id,
                        'amount' => $amount,
                        'admin_fee' => $adminFee,
                        'total_payment' => $totalPayment,
                        'bni_balance_after' => $runningBni,
                        'cashier_id' => $txSpec['cashier']->id,
                        'notes' => $txSpec['notes'],
                        'created_at' => $txTimestamp,
                        'updated_at' => $txTimestamp,
                    ]);

                    if ($classification['is_materai']) {
                        StampDutyRecord::create([
                            'record_date' => $dateString,
                            'quantity_sold' => $stampQty,
                            'quantity_purchased' => 0,
                            'remaining_stock' => $runningStampStock,
                            'amount' => $amount,
                            'cashier_id' => $txSpec['cashier']->id,
                            'notes' => 'Penjualan Materai '.$stampQty.' pcs @ Rp '.number_format($stampSellPrice, 0, ',', '.').' (Transaksi #'.$txNumber.')',
                            'created_at' => $txTimestamp,
                            'updated_at' => $txTimestamp,
                        ]);
                    }

                    $txNumber++;
                }

                $this->seedDailyRecap(
                    $dayPlan,
                    $date,
                    $openingBni,
                    $openingCash,
                    $runningBni,
                    $cashInSystem,
                    $runningStampStock,
                    $stampCostPrice,
                    $adminUser
                );
            }
        });
    }

    /**
     * Mengambil user asli (Admin & sampel Kasir dari Kelas X dan MPLB XI-1) tanpa membuat atau mengubah tabel users.
     *
     * @return array{kasir_pool: array<int, User>, today_kasirs: array<int, User>, admin: ?User}
     */
    private function resolveExistingUsers(): array
    {
        $activeCashiers = User::whereRelation('role', 'name', 'Kasir')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($activeCashiers->isEmpty()) {
            throw new RuntimeException('Tidak ada user Kasir aktif di database. DummyDataSeeder tidak membuat user baru agar data asli tetap aman.');
        }

        $kelasX = $activeCashiers->filter(
            fn (User $user): bool => strcasecmp((string) $user->class_group, 'Kelas X') === 0
        )->take(5)->values();

        $mplbXi = $activeCashiers->filter(
            fn (User $user): bool => strcasecmp((string) $user->class_group, 'MPLB XI-1') === 0
        )->take(5)->values();

        if ($kelasX->isNotEmpty() && $mplbXi->isNotEmpty()) {
            $todayKasirs = [$kelasX->first(), $mplbXi->first()];
            $pool = $this->interleaveCollections($kelasX, $mplbXi);
        } else {
            $pool = $activeCashiers->take(10)->values();
            $todayKasirs = $pool->count() >= 2
                ? [$pool[0], $pool[1]]
                : [$pool[0], $pool[0]];
        }

        $admin = User::whereRelation('role', 'name', 'Admin')
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        return [
            'kasir_pool' => $pool->all(),
            'today_kasirs' => $todayKasirs,
            'admin' => $admin,
        ];
    }

    /**
     * Menggabungkan dua koleksi siswa secara selang-seling agar sebaran kelas seimbang.
     *
     * @param  Collection<int, User>  $first
     * @param  Collection<int, User>  $second
     * @return Collection<int, User>
     */
    private function interleaveCollections(Collection $first, Collection $second): Collection
    {
        $merged = collect();
        $max = max($first->count(), $second->count());

        for ($i = 0; $i < $max; $i++) {
            if (isset($first[$i])) {
                $merged->push($first[$i]);
            }
            if (isset($second[$i])) {
                $merged->push($second[$i]);
            }
        }

        return $merged->unique('id')->values();
    }

    /**
     * Memastikan 18 jenis transaksi standar tersedia dan mengembalikannya dengan kunci kode.
     *
     * @return array<string, TransactionType>
     */
    private function resolveTransactionTypes(): array
    {
        $types = [];

        foreach (self::DEFAULT_TRANSACTION_TYPES as $code => $name) {
            $types[$code] = TransactionType::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'default_admin_fee' => TransactionType::defaultAdminFeeForCode($code),
                    'default_agent_fee' => TransactionType::defaultAgentFeeForCode($code),
                    'is_active' => true,
                ]
            );
        }

        return $types;
    }

    /**
     * Mengosongkan tabel operasional saja (tanpa menyentuh users, roles, transaction_types, settings).
     */
    private function clearOperationalTables(): void
    {
        Transaction::query()->delete();
        Customer::query()->delete();
        StampDutyRecord::query()->delete();
        StaffAttendance::query()->delete();
        DailyRecap::query()->delete();
    }

    /**
     * Mengisi daftar nasabah dummy dengan kombinasi is_default true dan false di seluruh jenis layanan.
     *
     * @param  array<string, TransactionType>  $types
     * @return array<string, Customer>
     */
    private function seedCustomers(array $types, User $editor): array
    {
        $definitions = [
            'suherman_setor' => ['type' => 'setor_tunai_bni', 'identifier' => '0234567891', 'name' => 'H. Suherman', 'default' => true],
            'koperasi_setor' => ['type' => 'setor_tunai_bni', 'identifier' => '0298765432', 'name' => 'Koperasi Sekolah SMKN 46', 'default' => true],
            'kantin_setor' => ['type' => 'setor_tunai_bni', 'identifier' => '0287654321', 'name' => 'Kantin Ibu Siti', 'default' => true],
            'titipan_setor' => ['type' => 'setor_tunai_bni', 'identifier' => '0299887766', 'name' => 'Rudi Hartono', 'default' => false],
            'rina_tarik' => ['type' => 'tarik_tunai', 'identifier' => '0211223344', 'name' => 'Rina Astuti', 'default' => true],
            'agus_tarik' => ['type' => 'tarik_tunai', 'identifier' => '0255667788', 'name' => 'Agus Salim', 'default' => true],
            'bambang_antar' => ['type' => 'setor_tunai_antar_bank', 'identifier' => '1370009876543', 'name' => 'Bambang Irawan', 'default' => true],
            'bambang_non_default' => ['type' => 'setor_tunai_antar_bank', 'identifier' => '01400887766', 'name' => 'Bambang Irawan', 'default' => false],
            'sumiati_pln_pre' => ['type' => 'pln_prepaid', 'identifier' => '14234567890', 'name' => 'Bu Sumiati', 'default' => true],
            'lab_pln' => ['type' => 'pln', 'identifier' => '538710023456', 'name' => 'Gedung Lab SMKN 46', 'default' => true],
            'fajar_tsel' => ['type' => 'pulsa_tsel', 'identifier' => '081298765432', 'name' => 'Fajar Nugraha', 'default' => true],
            'nanda_isat' => ['type' => 'pulsa_indosat', 'identifier' => '085788990011', 'name' => 'Nanda Wijaya', 'default' => true],
            'dika_xl' => ['type' => 'pulsa_xl', 'identifier' => '087811223344', 'name' => 'Dika Pratama', 'default' => true],
            'tono_tri' => ['type' => 'pulsa_3', 'identifier' => '089655443322', 'name' => 'Tono Saputra', 'default' => true],
            'rizky_dana' => ['type' => 'topup_dana', 'identifier' => '085712345678', 'name' => 'Rizky Alamsyah', 'default' => true],
            'maya_gopay' => ['type' => 'topup_gopay', 'identifier' => '087855443322', 'name' => 'Maya Tri Lestari', 'default' => true],
            'putri_spay' => ['type' => 'topup_spay', 'identifier' => '081344556677', 'name' => 'Putri Wulandari', 'default' => true],
            'supriyadi_bpjs' => ['type' => 'bpjs', 'identifier' => '0001234567890', 'name' => 'Supriyadi', 'default' => true],
            'telkom_tu' => ['type' => 'telkom', 'identifier' => '02184991234', 'name' => 'TU SMKN 46 Jakarta', 'default' => true],
            'pdam_hendra' => ['type' => 'pdam', 'identifier' => '7700981234', 'name' => 'Pak Hendra Jaya', 'default' => true],
            'telpon_guru' => ['type' => 'tagihan_telepon', 'identifier' => '02184995678', 'name' => 'Koperasi Guru', 'default' => true],
            'spp_aprilia' => ['type' => 'bayar_spp', 'identifier' => '9884456512611496', 'name' => 'Aprilia Putri (SPP)', 'default' => true],
            'spp_alfika' => ['type' => 'bayar_spp', 'identifier' => '9884456512510816', 'name' => "Al'Fika Dwi (SPP)", 'default' => true],
            'spp_cila_non_default' => ['type' => 'bayar_spp', 'identifier' => '9884456512611540', 'name' => 'Cila Tri Aulia', 'default' => false],
            'materai_ortu' => ['type' => 'materai', 'identifier' => 'MTR-20261112-A1B2', 'name' => 'Orang Tua Murid', 'default' => false],
            'materai_panitia' => ['type' => 'materai', 'identifier' => 'MTR-20261117-C3D4', 'name' => 'Panitia Ujian Sekolah', 'default' => false],
            'materai_tu' => ['type' => 'materai', 'identifier' => 'MTR-20261122-E5F6', 'name' => 'Staf Tata Usaha', 'default' => false],
            'materai_koperasi' => ['type' => 'materai', 'identifier' => 'MTR-20261126-G7H8', 'name' => 'Pengurus Koperasi', 'default' => false],
            'materai_alumni' => ['type' => 'materai', 'identifier' => 'MTR-20261129-J9K0', 'name' => 'Alumni Legalisir Ijazah', 'default' => false],
        ];

        $customers = [];

        foreach ($definitions as $key => $def) {
            $customers[$key] = Customer::create([
                'transaction_type_id' => $types[$def['type']]->id,
                'customer_identifier' => $def['identifier'],
                'customer_name' => $def['name'],
                'is_default' => $def['default'],
                'last_edited_by' => $editor->id,
            ]);
        }

        return $customers;
    }

    /**
     * Menyusun jadwal operasi 20 hari terakhir (H-19 sampai Hari Ini) dengan urutan kronologis.
     *
     * @param  array<int, User>  $kasirPool
     * @param  array<int, User>  $todayKasirs
     * @return array<int, array<string, mixed>>
     */
    private function buildDailySchedule(array $kasirPool, array $todayKasirs): array
    {
        $k = fn (int $index): User => $kasirPool[$index % count($kasirPool)];

        return [
            [
                'days_ago' => 19,
                'opening_cash' => 1500000,
                'opened_by' => $k(0),
                'recorded_by' => $k(1),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Hari pembukaan periode berjalan lancar, seluruh nominal sesuai mutasi.',
                'teacher_eod_note' => 'Pembukuan awal periode rapi dan klop.',
                'restock' => ['quantity' => 60, 'cashier' => $k(0), 'notes' => 'Stok awal pembukaan periode loket'],
                'attendances' => [
                    ['user' => $k(0), 'hour' => 7, 'minute' => 35, 'student_note' => 'Shift pagi membuka loket dan mengecek saldo awal BNI.', 'teacher_note' => 'Disiplin waktu pagi sangat baik.'],
                    ['user' => $k(1), 'hour' => 12, 'minute' => 45, 'student_note' => 'Shift siang membantu input tagihan PLN dan SPP.', 'teacher_note' => 'Catatan serah terima shift jelas.'],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_bni', 'customer' => 'suherman_setor', 'amount' => 1500000, 'admin_fee' => 3000, 'cashier' => $k(0), 'hour' => 8, 'minute' => 20, 'notes' => 'Setoran tabungan pribadi'],
                    ['type' => 'pln', 'customer' => 'lab_pln', 'amount' => 450000, 'admin_fee' => 3000, 'cashier' => $k(1), 'hour' => 13, 'minute' => 10, 'notes' => 'Tagihan listrik gedung lab bulanan'],
                    ['type' => 'bayar_spp', 'customer' => 'spp_aprilia', 'amount' => 350000, 'admin_fee' => 2500, 'cashier' => $k(1), 'hour' => 14, 'minute' => 5, 'notes' => 'Pembayaran SPP bulan berjalan'],
                ],
            ],
            [
                'days_ago' => 18,
                'opening_cash' => 2500000,
                'opened_by' => $k(2),
                'recorded_by' => $k(3),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Ada penarikan tunai besar pagi hari, uang kembalian tetap mencukupi.',
                'teacher_eod_note' => 'Verifikasi mutasi tarik tunai sesuai.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(2), 'hour' => 7, 'minute' => 40, 'student_note' => 'Shift pagi melayani tarik tunai dan pulsa.', 'teacher_note' => 'Teliti saat menghitung pecahan uang tunai.'],
                    ['user' => $k(3), 'hour' => 12, 'minute' => 50, 'student_note' => 'Shift siang melanjutkan rekonsiliasi kas laci.', 'teacher_note' => 'Baik dan cekatan.'],
                ],
                'transactions' => [
                    ['type' => 'tarik_tunai', 'customer' => 'rina_tarik', 'amount' => 1800000, 'admin_fee' => 5000, 'cashier' => $k(2), 'hour' => 9, 'minute' => 0, 'notes' => 'Penarikan tunai biaya operasional'],
                    ['type' => 'pulsa_indosat', 'customer' => 'nanda_isat', 'amount' => 50000, 'admin_fee' => 2000, 'cashier' => $k(3), 'hour' => 13, 'minute' => 25, 'notes' => 'Isi ulang pulsa Indosat 50rb'],
                ],
            ],
            [
                'days_ago' => 17,
                'opening_cash' => 1200000,
                'opened_by' => $k(4),
                'recorded_by' => $k(5),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Penjualan materai 3 pcs tercatat sinkron dengan stok.',
                'teacher_eod_note' => 'Stok materai dan kas tunai cocok.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(4), 'hour' => 7, 'minute' => 42, 'student_note' => 'Shift pagi melayani setoran koperasi.', 'teacher_note' => 'Pelayanan cepat dan ramah.'],
                    ['user' => $k(5), 'hour' => 12, 'minute' => 55, 'student_note' => 'Shift siang mencatat penjualan materai untuk orang tua murid.', 'teacher_note' => null],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_bni', 'customer' => 'koperasi_setor', 'amount' => 1250000, 'admin_fee' => 3000, 'cashier' => $k(4), 'hour' => 9, 'minute' => 15, 'notes' => 'Setoran kas koperasi sekolah'],
                    ['type' => 'materai', 'customer' => 'materai_ortu', 'amount' => 0, 'admin_fee' => 0, 'stamp_quantity' => 3, 'cashier' => $k(5), 'hour' => 13, 'minute' => 40, 'notes' => 'Pembelian materai surat pernyataan siswa'],
                ],
            ],
            [
                'days_ago' => 16,
                'opening_cash' => 1500000,
                'opened_by' => $k(6),
                'recorded_by' => $k(7),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Transfer antar bank dan topup e-wallet selesai tanpa kendala.',
                'teacher_eod_note' => 'Rekapitulasi klop.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(6), 'hour' => 7, 'minute' => 38, 'student_note' => 'Shift pagi berjalan tertib.', 'teacher_note' => 'Konsisten dalam pencatatan nomor referensi.'],
                    ['user' => $k(7), 'hour' => 13, 'minute' => 0, 'student_note' => 'Shift siang fokus transaksi topup dan tagihan telepon.', 'teacher_note' => 'Selesai tepat waktu.'],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_antar_bank', 'customer' => 'bambang_antar', 'amount' => 900000, 'admin_fee' => 6500, 'cashier' => $k(6), 'hour' => 10, 'minute' => 5, 'notes' => 'Transfer antar bank ke Mandiri'],
                    ['type' => 'topup_spay', 'customer' => 'putri_spay', 'amount' => 150000, 'admin_fee' => 2000, 'cashier' => $k(7), 'hour' => 13, 'minute' => 30, 'notes' => 'Topup ShopeePay'],
                    ['type' => 'tagihan_telepon', 'customer' => 'telpon_guru', 'amount' => 185000, 'admin_fee' => 2500, 'cashier' => $k(7), 'hour' => 14, 'minute' => 20, 'notes' => 'Pembayaran tagihan telepon kantor guru'],
                ],
            ],
            [
                'days_ago' => 15,
                'opening_cash' => 2200000,
                'opened_by' => $k(8),
                'recorded_by' => $k(9),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Saldo rekening BNI bertambah dari tarik tunai, kas fisik sesuai.',
                'teacher_eod_note' => 'Penghitungan uang fisik rapi.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(8), 'hour' => 7, 'minute' => 32, 'student_note' => 'Shift pagi membuka loket tepat pukul 07.30.', 'teacher_note' => 'Sangat baik.'],
                    ['user' => $k(9), 'hour' => 12, 'minute' => 48, 'student_note' => 'Shift siang melayani tarik tunai dan BPJS.', 'teacher_note' => 'Teliti memeriksa struk EDC.'],
                ],
                'transactions' => [
                    ['type' => 'tarik_tunai', 'customer' => 'agus_tarik', 'amount' => 1500000, 'admin_fee' => 5000, 'cashier' => $k(8), 'hour' => 9, 'minute' => 40, 'notes' => 'Tarik tunai gaji honorer'],
                    ['type' => 'bpjs', 'customer' => 'supriyadi_bpjs', 'amount' => 150000, 'admin_fee' => 2500, 'cashier' => $k(9), 'hour' => 13, 'minute' => 15, 'notes' => 'Iuran BPJS Kesehatan keluarga'],
                ],
            ],
            [
                'days_ago' => 14,
                'opening_cash' => 1000000,
                'opened_by' => $k(0),
                'recorded_by' => $k(0),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Shift tunggal hari Jumat berjalan lancar.',
                'teacher_eod_note' => 'Disetujui, laporan lengkap.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(0), 'hour' => 7, 'minute' => 30, 'student_note' => 'Bertugas shift penuh Jumat, melayani token PLN dan PDAM.', 'teacher_note' => 'Mandiri dan akurat.'],
                ],
                'transactions' => [
                    ['type' => 'pln_prepaid', 'customer' => 'sumiati_pln_pre', 'amount' => 200000, 'admin_fee' => 2500, 'cashier' => $k(0), 'hour' => 8, 'minute' => 50, 'notes' => 'Token listrik rumah 200rb'],
                    ['type' => 'pdam', 'customer' => 'pdam_hendra', 'amount' => 135000, 'admin_fee' => 2500, 'cashier' => $k(0), 'hour' => 10, 'minute' => 35, 'notes' => 'Pembayaran tagihan air PDAM'],
                ],
            ],
            [
                'days_ago' => 13,
                'opening_cash' => 1500000,
                'opened_by' => $k(1),
                'recorded_by' => $k(2),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Setoran kantin dan tagihan Telkom kantor TU sesuai mutasi.',
                'teacher_eod_note' => 'Terverifikasi sesuai mutasi BNI.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(1), 'hour' => 7, 'minute' => 45, 'student_note' => 'Shift pagi menerima setoran kantin.', 'teacher_note' => null],
                    ['user' => $k(2), 'hour' => 12, 'minute' => 50, 'student_note' => 'Shift siang menyelesaikan pembayaran Telkom dan pulsa XL.', 'teacher_note' => 'Kerja bagus.'],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_bni', 'customer' => 'kantin_setor', 'amount' => 850000, 'admin_fee' => 3000, 'cashier' => $k(1), 'hour' => 9, 'minute' => 10, 'notes' => 'Setoran pendapatan kantin mingguan'],
                    ['type' => 'telkom', 'customer' => 'telkom_tu', 'amount' => 320000, 'admin_fee' => 2500, 'cashier' => $k(2), 'hour' => 13, 'minute' => 20, 'notes' => 'Tagihan internet Indihome TU'],
                    ['type' => 'pulsa_xl', 'customer' => 'dika_xl', 'amount' => 30000, 'admin_fee' => 2000, 'cashier' => $k(2), 'hour' => 14, 'minute' => 10, 'notes' => 'Pulsa XL reguler'],
                ],
            ],
            [
                'days_ago' => 12,
                'opening_cash' => 2000000,
                'opened_by' => $k(3),
                'recorded_by' => $k(4),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Tarik tunai dan penjualan 4 pcs materai panitia ujian klop.',
                'teacher_eod_note' => 'Saldo dan stok materai cocok.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(3), 'hour' => 7, 'minute' => 36, 'student_note' => 'Shift pagi lancar, 2 nasabah dilayani.', 'teacher_note' => 'Rapi dan sopan.'],
                    ['user' => $k(4), 'hour' => 12, 'minute' => 44, 'student_note' => 'Shift siang mencatat transaksi materai panitia ujian.', 'teacher_note' => 'Catatan stok tepat.'],
                ],
                'transactions' => [
                    ['type' => 'tarik_tunai', 'customer' => 'rina_tarik', 'amount' => 1200000, 'admin_fee' => 4000, 'cashier' => $k(3), 'hour' => 9, 'minute' => 25, 'notes' => 'Penarikan tunai keperluan kelas'],
                    ['type' => 'materai', 'customer' => 'materai_panitia', 'amount' => 0, 'admin_fee' => 0, 'stamp_quantity' => 4, 'cashier' => $k(4), 'hour' => 13, 'minute' => 50, 'notes' => 'Pembelian materai berkas panitia ujian'],
                ],
            ],
            [
                'days_ago' => 11,
                'opening_cash' => 1200000,
                'opened_by' => $k(5),
                'recorded_by' => $k(6),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Pembayaran SPP dan pulsa Tri tercatat normal.',
                'teacher_eod_note' => 'Verifikasi selesai.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(5), 'hour' => 7, 'minute' => 40, 'student_note' => 'Shift pagi membantu transaksi SPP siswa.', 'teacher_note' => 'Sudah baik.'],
                    ['user' => $k(6), 'hour' => 12, 'minute' => 52, 'student_note' => 'Shift siang cek mutasi akhir.', 'teacher_note' => 'Sesuai prosedur.'],
                ],
                'transactions' => [
                    ['type' => 'bayar_spp', 'customer' => 'spp_alfika', 'amount' => 350000, 'admin_fee' => 2500, 'cashier' => $k(5), 'hour' => 8, 'minute' => 45, 'notes' => 'Pembayaran SPP XI'],
                    ['type' => 'pulsa_3', 'customer' => 'tono_tri', 'amount' => 25000, 'admin_fee' => 2000, 'cashier' => $k(6), 'hour' => 13, 'minute' => 15, 'notes' => 'Isi pulsa Tri 25rb'],
                    ['type' => 'topup_dana', 'customer' => 'rizky_dana', 'amount' => 100000, 'admin_fee' => 2000, 'cashier' => $k(6), 'hour' => 14, 'minute' => 0, 'notes' => 'Topup DANA'],
                ],
            ],
            [
                'days_ago' => 10,
                'opening_cash' => 1500000,
                'opened_by' => $k(7),
                'recorded_by' => $k(8),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Penambahan stok 30 pcs materai dari Kantor Pos sudah diinput.',
                'teacher_eod_note' => 'Restock materai dan transaksi harian klop.',
                'restock' => ['quantity' => 30, 'cashier' => $k(7), 'notes' => 'Pembelian stok materai di Kantor Pos'],
                'attendances' => [
                    ['user' => $k(7), 'hour' => 7, 'minute' => 34, 'student_note' => 'Shift pagi input restock 30 pcs materai sebelum layanan dibuka.', 'teacher_note' => 'Inisiatif bagus menjaga stok.'],
                    ['user' => $k(8), 'hour' => 12, 'minute' => 47, 'student_note' => 'Shift siang memproses topup GoPay dan setoran.', 'teacher_note' => null],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_bni', 'customer' => 'titipan_setor', 'amount' => 600000, 'admin_fee' => 3000, 'cashier' => $k(7), 'hour' => 9, 'minute' => 5, 'notes' => 'Setoran tunai rekening titipan'],
                    ['type' => 'topup_gopay', 'customer' => 'maya_gopay', 'amount' => 250000, 'admin_fee' => 2000, 'cashier' => $k(8), 'hour' => 13, 'minute' => 35, 'notes' => 'Topup GoPay saldo harian'],
                ],
            ],
            [
                'days_ago' => 9,
                'opening_cash' => 2500000,
                'opened_by' => $k(9),
                'recorded_by' => $k(0),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Tarik tunai siang hari dan transfer antar bank non-default lancar.',
                'teacher_eod_note' => 'Disetujui, nominal besar sudah dicek ulang.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(9), 'hour' => 7, 'minute' => 39, 'student_note' => 'Shift pagi melayani transfer antar bank.', 'teacher_note' => 'Teliti memverifikasi rekening tujuan.'],
                    ['user' => $k(0), 'hour' => 12, 'minute' => 51, 'student_note' => 'Shift siang melayani tarik tunai Rp 2.000.000.', 'teacher_note' => 'Penghitungan uang akurat.'],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_antar_bank', 'customer' => 'bambang_non_default', 'amount' => 500000, 'admin_fee' => 6500, 'cashier' => $k(9), 'hour' => 9, 'minute' => 30, 'notes' => 'Transfer ke rekening mitra sementara'],
                    ['type' => 'tarik_tunai', 'customer' => 'agus_tarik', 'amount' => 2000000, 'admin_fee' => 6000, 'cashier' => $k(0), 'hour' => 13, 'minute' => 45, 'notes' => 'Tarik tunai kas kegiatan OSIS'],
                ],
            ],
            [
                'days_ago' => 8,
                'opening_cash' => 1200000,
                'opened_by' => $k(1),
                'recorded_by' => $k(3),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Semua transaksi PPOB dan pulsa sesuai mutasi.',
                'teacher_eod_note' => 'Sesuai laporan.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(1), 'hour' => 7, 'minute' => 41, 'student_note' => 'Shift pagi melayani pulsa Telkomsel dan token PLN.', 'teacher_note' => 'Baik.'],
                    ['user' => $k(3), 'hour' => 12, 'minute' => 49, 'student_note' => 'Shift siang melayani SPP siswa.', 'teacher_note' => null],
                ],
                'transactions' => [
                    ['type' => 'pulsa_tsel', 'customer' => 'fajar_tsel', 'amount' => 100000, 'admin_fee' => 2000, 'cashier' => $k(1), 'hour' => 9, 'minute' => 0, 'notes' => 'Pulsa Telkomsel 100rb'],
                    ['type' => 'pln_prepaid', 'customer' => 'sumiati_pln_pre', 'amount' => 100000, 'admin_fee' => 2500, 'cashier' => $k(1), 'hour' => 10, 'minute' => 40, 'notes' => 'Token listrik 100rb'],
                    ['type' => 'bayar_spp', 'customer' => 'spp_cila_non_default', 'amount' => 350000, 'admin_fee' => 2500, 'cashier' => $k(3), 'hour' => 13, 'minute' => 25, 'notes' => 'Pembayaran SPP kelas X'],
                ],
            ],
            [
                'days_ago' => 7,
                'opening_cash' => 1000000,
                'opened_by' => $k(2),
                'recorded_by' => $k(2),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Setoran mingguan koperasi dan penjualan 2 pcs materai pas.',
                'teacher_eod_note' => 'Terverifikasi.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(2), 'hour' => 7, 'minute' => 33, 'student_note' => 'Shift penuh melayani setoran koperasi dan penjualan materai TU.', 'teacher_note' => 'Laporan akhir shift sangat rapi.'],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_bni', 'customer' => 'koperasi_setor', 'amount' => 2100000, 'admin_fee' => 5000, 'cashier' => $k(2), 'hour' => 9, 'minute' => 20, 'notes' => 'Setoran omzet mingguan koperasi'],
                    ['type' => 'materai', 'customer' => 'materai_tu', 'amount' => 0, 'admin_fee' => 0, 'stamp_quantity' => 2, 'cashier' => $k(2), 'hour' => 11, 'minute' => 15, 'notes' => 'Pembelian materai surat dinas TU'],
                ],
            ],
            [
                'days_ago' => 6,
                'opening_cash' => 2400000,
                'opened_by' => $k(4),
                'recorded_by' => $k(5),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Penarikan tunai dan pembayaran BPJS & PDAM klop.',
                'teacher_eod_note' => 'Rekonsiliasi sesuai.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(4), 'hour' => 7, 'minute' => 37, 'student_note' => 'Shift pagi melayani tarik tunai.', 'teacher_note' => 'Bagus, uang pecahan dicek dua kali.'],
                    ['user' => $k(5), 'hour' => 12, 'minute' => 45, 'student_note' => 'Shift siang menyelesaikan pembayaran tagihan warga.', 'teacher_note' => 'Baik.'],
                ],
                'transactions' => [
                    ['type' => 'tarik_tunai', 'customer' => 'rina_tarik', 'amount' => 1600000, 'admin_fee' => 5000, 'cashier' => $k(4), 'hour' => 9, 'minute' => 15, 'notes' => 'Tarik tunai tabungan'],
                    ['type' => 'bpjs', 'customer' => 'supriyadi_bpjs', 'amount' => 150000, 'admin_fee' => 2500, 'cashier' => $k(5), 'hour' => 13, 'minute' => 5, 'notes' => 'Pembayaran iuran BPJS'],
                    ['type' => 'pdam', 'customer' => 'pdam_hendra', 'amount' => 140000, 'admin_fee' => 2500, 'cashier' => $k(5), 'hour' => 14, 'minute' => 15, 'notes' => 'Tagihan PDAM bulan berjalan'],
                ],
            ],
            [
                'days_ago' => 5,
                'opening_cash' => 1500000,
                'opened_by' => $k(6),
                'recorded_by' => $k(7),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Topup e-wallet dan tagihan listrik lab cocok dengan saldo BNI.',
                'teacher_eod_note' => 'Verifikasi selesai tepat waktu.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(6), 'hour' => 7, 'minute' => 43, 'student_note' => 'Shift pagi melayani setor tunai kantin.', 'teacher_note' => 'Tertib administrasi.'],
                    ['user' => $k(7), 'hour' => 12, 'minute' => 54, 'student_note' => 'Shift siang melayani topup e-wallet dan PLN.', 'teacher_note' => null],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_bni', 'customer' => 'kantin_setor', 'amount' => 950000, 'admin_fee' => 3000, 'cashier' => $k(6), 'hour' => 8, 'minute' => 55, 'notes' => 'Setoran harian kantin'],
                    ['type' => 'topup_dana', 'customer' => 'rizky_dana', 'amount' => 200000, 'admin_fee' => 2000, 'cashier' => $k(7), 'hour' => 13, 'minute' => 10, 'notes' => 'Topup saldo DANA'],
                    ['type' => 'pln', 'customer' => 'lab_pln', 'amount' => 420000, 'admin_fee' => 3000, 'cashier' => $k(7), 'hour' => 14, 'minute' => 5, 'notes' => 'Pembayaran tagihan listrik lab'],
                ],
            ],
            [
                'days_ago' => 4,
                'opening_cash' => 2200000,
                'opened_by' => $k(8),
                'recorded_by' => $k(9),
                'verified' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Tarik tunai dan transfer antar bank selesai tanpa selisih.',
                'teacher_eod_note' => 'Disetujui oleh guru pembimbing.',
                'restock' => null,
                'attendances' => [
                    ['user' => $k(8), 'hour' => 7, 'minute' => 35, 'student_note' => 'Shift pagi membantu transaksi transfer antar bank.', 'teacher_note' => 'Baik dan teliti.'],
                    ['user' => $k(9), 'hour' => 12, 'minute' => 48, 'student_note' => 'Shift siang menutup loket dan memeriksa fisik kas.', 'teacher_note' => 'Laporan EOD akurat.'],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_antar_bank', 'customer' => 'bambang_antar', 'amount' => 750000, 'admin_fee' => 6500, 'cashier' => $k(8), 'hour' => 9, 'minute' => 45, 'notes' => 'Transfer antar bank Mandiri'],
                    ['type' => 'tarik_tunai', 'customer' => 'agus_tarik', 'amount' => 1400000, 'admin_fee' => 5000, 'cashier' => $k(9), 'hour' => 13, 'minute' => 20, 'notes' => 'Tarik tunai kebutuhan guru'],
                ],
            ],
            [
                'days_ago' => 3,
                'opening_cash' => 1200000,
                'opened_by' => $k(0),
                'recorded_by' => $k(1),
                'verified' => false,
                'cash_discrepancy' => 0,
                'eod_note' => 'Restock 25 pcs materai dan penjualan 5 pcs materai koperasi tercatat lengkap.',
                'teacher_eod_note' => null,
                'restock' => ['quantity' => 25, 'cashier' => $k(0), 'notes' => 'Restock materai persiapan akhir bulan'],
                'attendances' => [
                    ['user' => $k(0), 'hour' => 7, 'minute' => 31, 'student_note' => 'Shift pagi input restock 25 pcs materai dan transaksi pulsa.', 'teacher_note' => null],
                    ['user' => $k(1), 'hour' => 12, 'minute' => 46, 'student_note' => 'Shift siang memproses penjualan 5 pcs materai koperasi.', 'teacher_note' => 'Catatan stok materai sudah sesuai.'],
                ],
                'transactions' => [
                    ['type' => 'pulsa_tsel', 'customer' => 'fajar_tsel', 'amount' => 50000, 'admin_fee' => 2000, 'cashier' => $k(0), 'hour' => 9, 'minute' => 10, 'notes' => 'Pulsa Telkomsel 50rb'],
                    ['type' => 'materai', 'customer' => 'materai_koperasi', 'amount' => 0, 'admin_fee' => 0, 'stamp_quantity' => 5, 'cashier' => $k(1), 'hour' => 13, 'minute' => 40, 'notes' => 'Pembelian 5 pcs materai akta koperasi'],
                ],
            ],
            [
                'days_ago' => 2,
                'opening_cash' => 1500000,
                'opened_by' => $k(2),
                'recorded_by' => $k(3),
                'verified' => false,
                'cash_discrepancy' => -5000,
                'eod_note' => 'Selisih kurang kas fisik Rp 5.000 (kemungkinan salah kembalian saat shift siang, sudah dilaporkan ke guru).',
                'teacher_eod_note' => null,
                'restock' => null,
                'attendances' => [
                    ['user' => $k(2), 'hour' => 7, 'minute' => 38, 'student_note' => 'Shift pagi melayani pembayaran Telkom dan GoPay.', 'teacher_note' => null],
                    ['user' => $k(3), 'hour' => 12, 'minute' => 50, 'student_note' => 'Shift siang terdapat selisih kas kurang Rp 5.000 saat tutup loket.', 'teacher_note' => null],
                ],
                'transactions' => [
                    ['type' => 'telkom', 'customer' => 'telkom_tu', 'amount' => 310000, 'admin_fee' => 2500, 'cashier' => $k(2), 'hour' => 9, 'minute' => 5, 'notes' => 'Tagihan internet sekolah'],
                    ['type' => 'topup_gopay', 'customer' => 'maya_gopay', 'amount' => 150000, 'admin_fee' => 2000, 'cashier' => $k(3), 'hour' => 13, 'minute' => 30, 'notes' => 'Topup GoPay 150rb'],
                    ['type' => 'pln_prepaid', 'customer' => 'sumiati_pln_pre', 'amount' => 100000, 'admin_fee' => 2500, 'cashier' => $k(3), 'hour' => 14, 'minute' => 15, 'notes' => 'Token listrik PLN 100rb'],
                ],
            ],
            [
                'days_ago' => 1,
                'opening_cash' => 2300000,
                'opened_by' => $k(4),
                'recorded_by' => $k(5),
                'verified' => false,
                'cash_discrepancy' => 0,
                'eod_note' => 'Rekap akhir shift kemarin klop, menunggu verifikasi guru pembimbing.',
                'teacher_eod_note' => null,
                'restock' => null,
                'attendances' => [
                    ['user' => $k(4), 'hour' => 7, 'minute' => 34, 'student_note' => 'Shift pagi menerima setoran H. Suherman dan SPP.', 'teacher_note' => 'Sudah dicek fisik, menunggu verifikasi EOD.'],
                    ['user' => $k(5), 'hour' => 12, 'minute' => 45, 'student_note' => 'Shift siang melayani tarik tunai dan pulsa Indosat.', 'teacher_note' => null],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_bni', 'customer' => 'suherman_setor', 'amount' => 2000000, 'admin_fee' => 3000, 'cashier' => $k(4), 'hour' => 8, 'minute' => 40, 'notes' => 'Setoran usaha mingguan'],
                    ['type' => 'tarik_tunai', 'customer' => 'rina_tarik', 'amount' => 1750000, 'admin_fee' => 5000, 'cashier' => $k(5), 'hour' => 13, 'minute' => 15, 'notes' => 'Tarik tunai keperluan pribadi'],
                    ['type' => 'pulsa_indosat', 'customer' => 'nanda_isat', 'amount' => 50000, 'admin_fee' => 2000, 'cashier' => $k(5), 'hour' => 14, 'minute' => 5, 'notes' => 'Pulsa Indosat 50rb'],
                ],
            ],
            [
                'days_ago' => 0,
                'opening_cash' => 500000,
                'opened_by' => $todayKasirs[0],
                'recorded_by' => null,
                'verified' => false,
                'is_open_today' => true,
                'cash_discrepancy' => 0,
                'eod_note' => 'Loket dibuka pagi sesuai sisa saldo BNI penutupan kemarin.',
                'teacher_eod_note' => null,
                'restock' => null,
                'attendances' => [
                    ['user' => $todayKasirs[0], 'hour' => 7, 'minute' => 30, 'student_note' => 'Shift pagi hadir tepat waktu, loket BNI dan printer struk siap digunakan.', 'teacher_note' => null],
                    ['user' => $todayKasirs[1], 'hour' => 8, 'minute' => 0, 'student_note' => 'Shift pendamping siap melayani transaksi siswa dan warga sekolah.', 'teacher_note' => null],
                ],
                'transactions' => [
                    ['type' => 'setor_tunai_bni', 'customer' => 'suherman_setor', 'amount' => 1500000, 'admin_fee' => 3000, 'cashier' => $todayKasirs[0], 'hour' => 8, 'minute' => 25, 'notes' => 'Setoran tabungan pagi'],
                    ['type' => 'bayar_spp', 'customer' => 'spp_aprilia', 'amount' => 350000, 'admin_fee' => 2500, 'cashier' => $todayKasirs[1], 'hour' => 9, 'minute' => 10, 'notes' => 'Pembayaran SPP bulan berjalan'],
                    ['type' => 'materai', 'customer' => 'materai_alumni', 'amount' => 0, 'admin_fee' => 0, 'stamp_quantity' => 2, 'cashier' => $todayKasirs[0], 'hour' => 10, 'minute' => 5, 'notes' => 'Pembelian 2 pcs materai legalisir ijazah'],
                ],
            ],
        ];
    }

    /**
     * Klasifikasikan tipe transaksi persis seperti aturan bisnis di CashierController.
     *
     * @return array{is_materai: bool, is_tarik: bool}
     */
    private function classifyTransactionType(TransactionType $type): array
    {
        $code = strtolower($type->code);
        $name = strtolower($type->name);

        return [
            'is_materai' => in_array($code, ['materai', 'mtr'], true)
                || str_contains($code, 'materai')
                || str_contains($name, 'materai'),
            'is_tarik' => str_contains($code, 'tarik')
                || str_contains($name, 'tarik'),
        ];
    }

    /**
     * Menyimpan record DailyRecap (tutup buku untuk hari historis atau loket aktif untuk hari ini).
     *
     * @param  array<string, mixed>  $dayPlan
     */
    private function seedDailyRecap(
        array $dayPlan,
        Carbon $date,
        float $openingBni,
        float $openingCash,
        float $endingBni,
        float $cashInSystem,
        int $endingStamps,
        int $stampCostPrice,
        ?User $adminUser
    ): void {
        $isOpenToday = (bool) ($dayPlan['is_open_today'] ?? false);

        if ($isOpenToday) {
            DailyRecap::create([
                'recap_date' => $date->toDateString(),
                'opening_bni_balance' => $openingBni,
                'opening_cash_balance' => $openingCash,
                'bni_balance_remaining' => $endingBni,
                'cash_amount' => $openingCash,
                'stamp_remaining_value' => null,
                'total' => null,
                'notes' => $dayPlan['eod_note'],
                'opened_by' => $dayPlan['opened_by']->id,
                'recorded_by' => null,
                'verified_by' => null,
                'is_closed' => false,
                'created_at' => $date->copy()->setTime(7, 30),
                'updated_at' => $date->copy()->setTime(10, 5),
            ]);

            return;
        }

        $actualCash = max(0.0, $cashInSystem + (float) $dayPlan['cash_discrepancy']);
        $totalValuation = $endingBni + $actualCash + ($endingStamps * $stampCostPrice);

        $notes = $dayPlan['eod_note'];
        $verifiedBy = null;

        if ($dayPlan['verified'] && $adminUser !== null) {
            $verifiedBy = $adminUser->id;
            if (! empty($dayPlan['teacher_eod_note'])) {
                $notes .= ' | Catatan Guru: '.$dayPlan['teacher_eod_note'];
            }
        }

        DailyRecap::create([
            'recap_date' => $date->toDateString(),
            'opening_bni_balance' => $openingBni,
            'opening_cash_balance' => $openingCash,
            'bni_balance_remaining' => $endingBni,
            'cash_amount' => $actualCash,
            'stamp_remaining_value' => $endingStamps,
            'system_bni_balance' => $endingBni,
            'system_cash_amount' => $cashInSystem,
            'system_stamp_count' => $endingStamps,
            'total' => $totalValuation,
            'notes' => $notes,
            'opened_by' => $dayPlan['opened_by']->id,
            'recorded_by' => $dayPlan['recorded_by']->id,
            'verified_by' => $verifiedBy,
            'is_closed' => true,
            'created_at' => $date->copy()->setTime(16, 15),
            'updated_at' => $date->copy()->setTime(16, 30),
        ]);
    }
}

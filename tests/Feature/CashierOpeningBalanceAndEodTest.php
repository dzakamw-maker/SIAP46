<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailyRecap;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierOpeningBalanceAndEodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function createCashierUser(string $username = 'kasir1', string $fullName = 'Agus Kasir'): User
    {
        $kasirRole = Role::firstOrCreate(['name' => 'Kasir']);

        return User::create([
            'role_id' => $kasirRole->id,
            'full_name' => $fullName,
            'username' => $username,
            'password' => 'secret123',
            'is_active' => true,
        ]);
    }

    public function test_cashier_dashboard_shows_unopened_banner_when_no_opening_balance(): void
    {
        $cashier = $this->createCashierUser();
        StaffAttendance::create([
            'attendance_date' => today(),
            'user_id' => $cashier->id,
            'checked_in_at' => now(),
        ]);

        $response = $this->actingAs($cashier)->get(route('kasir.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Loket Kasir Belum Dibuka Hari Ini');
        $response->assertSee('Buka Loket Dahulu');
        $response->assertSee('Buka Loket Sekarang');
    }

    public function test_cashier_can_store_opening_balance_successfully(): void
    {
        $cashier = $this->createCashierUser();

        $response = $this->actingAs($cashier)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 500000,
            'notes' => 'Loket pagi dibuka dengan lancar',
        ]);

        $response->assertRedirect(route('kasir.dashboard'));
        $response->assertSessionHas('success');

        $recap = DailyRecap::whereDate('recap_date', today())->first();
        $this->assertNotNull($recap);
        $this->assertEquals(5000000, (float) $recap->opening_bni_balance);
        $this->assertEquals(500000, (float) $recap->opening_cash_balance);
        $this->assertEquals(5000000, (float) $recap->bni_balance_remaining);
        $this->assertEquals(500000, (float) $recap->cash_amount);
        $this->assertEquals($cashier->id, $recap->opened_by);

        // Dashboard sekarang menampilkan loket aktif
        $dashboardResponse = $this->actingAs($cashier)->get(route('kasir.dashboard'));
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Loket Hari Ini Aktif');
        $dashboardResponse->assertSee('Agus Kasir');
        $dashboardResponse->assertSee('5.000.000');
    }

    public function test_another_cashier_sees_opened_loket_and_can_transact(): void
    {
        $cashier1 = $this->createCashierUser('kasir1', 'Kasir Pertama');
        $cashier2 = $this->createCashierUser('kasir2', 'Kasir Kedua');

        // Kasir 1 membuka loket
        $this->actingAs($cashier1)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 7500000,
            'opening_cash_balance' => 1000000,
        ]);

        // Kasir 2 masuk ke dashboard: tidak ditanya saldo awal lagi, banner aktif terlihat, namun wajib isi presensi pribadi dahulu
        $response = $this->actingAs($cashier2)->get(route('kasir.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Loket Hari Ini Aktif');
        $response->assertSee('Kasir Pertama');
        $response->assertSee('7.500.000');
        $response->assertSee('Isi Presensi Dahulu');
        $response->assertDontSee('Buka Loket Dahulu');

        // Setelah Kasir 2 mencatat presensi shift, tombol Proses Transaksi tersedia
        $this->actingAs($cashier2)->post(route('kasir.attendance.store'), [
            'student_note' => 'Shift siang siap bertugas',
        ])->assertRedirect(route('kasir.dashboard'));

        $afterAttendance = $this->actingAs($cashier2)->get(route('kasir.dashboard'));
        $afterAttendance->assertStatus(200);
        $afterAttendance->assertSee('Proses Transaksi');
    }

    public function test_transaction_calculates_and_updates_running_bni_balance(): void
    {
        $cashier = $this->createCashierUser();
        $type = TransactionType::firstOrCreate(
            ['code' => 'transfer_bni'],
            ['name' => 'Transfer BNI', 'default_admin_fee' => 5000, 'is_active' => true]
        );

        // Buka loket dengan saldo awal 10.000.000
        $this->actingAs($cashier)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 10000000,
            'opening_cash_balance' => 500000,
        ]);

        // Buat transaksi transfer 2.000.000
        $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $type->id,
            'customer_name' => 'Budi Santoso',
            'customer_identifier' => '0123456789',
            'amount' => 2000000,
            'admin_fee' => 5000,
        ]);

        $tx = Transaction::whereDate('transaction_date', today())->latest('id')->first();
        $this->assertNotNull($tx);
        $this->assertEquals(2000000, (float) $tx->amount);
        $this->assertEquals(5000, (float) $tx->admin_fee);
        $this->assertEquals(2005000, (float) $tx->total_payment);
        $this->assertEquals(8000000, (float) $tx->bni_balance_after); // 10.000.000 - 2.000.000

        $recap = DailyRecap::whereDate('recap_date', today())->first();
        $this->assertNotNull($recap);
        $this->assertEquals(8000000, (float) $recap->bni_balance_remaining);
    }

    public function test_tarik_tunai_increases_bni_balance(): void
    {
        $cashier = $this->createCashierUser();
        $tarikType = TransactionType::firstOrCreate(
            ['code' => 'tarik_tunai'],
            ['name' => 'Tarik Tunai', 'is_active' => true]
        );

        // Buka loket dengan saldo awal 5.000.000
        $this->actingAs($cashier)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 2000000,
        ]);

        // Customer tarik tunai 1.000.000 (uang masuk ke rekening agen BNI, fisik keluar ke customer)
        $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $tarikType->id,
            'customer_name' => 'Siti Rahma',
            'customer_identifier' => '9876543210',
            'amount' => 1000000,
            'admin_fee' => 5000,
        ]);

        $tx = Transaction::whereDate('transaction_date', today())->latest('id')->first();
        $this->assertNotNull($tx);
        $this->assertEquals(1000000, (float) $tx->amount);
        $this->assertEquals(6000000, (float) $tx->bni_balance_after); // 5.000.000 + 1.000.000

        $recap = DailyRecap::whereDate('recap_date', today())->first();
        $this->assertNotNull($recap);
        $this->assertEquals(6000000, (float) $recap->bni_balance_remaining);
    }

    public function test_cashier_can_view_and_submit_eod_report(): void
    {
        $cashier = $this->createCashierUser();

        // Buka loket
        $this->actingAs($cashier)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 1000000,
        ]);

        // Cek halaman EOD
        $response = $this->actingAs($cashier)->get(route('kasir.eod'));
        $response->assertStatus(200);
        $response->assertSee('Buat Laporan Rekap Harian');
        $response->assertSee('5.000.000');

        // Submit EOD
        $submitResponse = $this->actingAs($cashier)->post(route('kasir.eod.store'), [
            'actual_bni_balance' => 4950000,
            'actual_cash_amount' => 1050000,
            'actual_stamp_count' => 25,
            'notes' => 'Rekap harian klop, selisih 0',
        ]);

        $submitResponse->assertRedirect(route('kasir.eod'));
        $submitResponse->assertSessionHas('success');

        $recap = DailyRecap::whereDate('recap_date', today())->first();
        $this->assertNotNull($recap);
        $this->assertEquals(4950000, (float) $recap->bni_balance_remaining);
        $this->assertEquals(1050000, (float) $recap->cash_amount);
        $this->assertEquals(25, (int) $recap->stamp_remaining_value);
        $this->assertTrue($recap->is_closed);
        $this->assertEquals($cashier->id, $recap->recorded_by);
        $this->assertEquals('Rekap harian klop, selisih 0', $recap->notes);
    }

    public function test_eod_valuates_remaining_stamps_using_configured_cost_price(): void
    {
        $cashier = $this->createCashierUser();
        Setting::setValue(Setting::STAMP_COST_PRICE, 9500);

        $this->actingAs($cashier)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 1000000,
            'opening_cash_balance' => 100000,
        ]);

        $this->actingAs($cashier)->post(route('kasir.eod.store'), [
            'actual_bni_balance' => 1000000,
            'actual_cash_amount' => 100000,
            'actual_stamp_count' => 10,
        ])->assertRedirect(route('kasir.eod'));

        $recap = DailyRecap::whereDate('recap_date', today())->first();
        // 1.000.000 + 100.000 + (10 * 9.500) = 1.195.000
        $this->assertEquals(1195000, (float) $recap->total);
    }

    public function test_eod_stores_system_snapshots_and_locks_after_teacher_verification(): void
    {
        $cashier = $this->createCashierUser('kasir_lock', 'Kasir Lock');
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Guru Verifikator',
            'username' => 'guru_lock',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $type = TransactionType::where('code', 'setor_tunai_bni')->firstOrFail();

        // Buka loket: BNI 5.000.000, Kas 500.000
        $this->actingAs($cashier)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 500000,
        ]);

        // Proses 1 transaksi setor 1.000.000 (+ admin 3.000 -> BNI sistem 4.000.000, Kas sistem 1.503.000)
        $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $type->id,
            'customer_identifier' => '0123456789',
            'customer_name' => 'Budi EOD',
            'amount' => 1000000,
        ]);

        // Kasir kirim EOD dengan selisih kurang kas Rp 5.500 (aktual 1.497.500)
        $this->actingAs($cashier)->post(route('kasir.eod.store'), [
            'actual_bni_balance' => 4000000,
            'actual_cash_amount' => 1497500,
            'actual_stamp_count' => 0,
            'notes' => 'Selisih kas kurang 5000',
        ])->assertRedirect(route('kasir.eod'));

        $recap = DailyRecap::whereDate('recap_date', today())->first();
        $this->assertEquals(4000000, (float) $recap->system_bni_balance);
        $this->assertEquals(1503000, (float) $recap->system_cash_amount);
        $this->assertEquals(0, (int) $recap->system_stamp_count);

        // Sebelum diverifikasi guru, kasir masih boleh revisi EOD
        $this->actingAs($cashier)->post(route('kasir.eod.store'), [
            'actual_bni_balance' => 4000000,
            'actual_cash_amount' => 1503000,
            'actual_stamp_count' => 0,
            'notes' => 'Revisi uang laci ditemukan, klop',
        ])->assertRedirect(route('kasir.eod'));

        $recap->refresh();
        $this->assertEquals(1503000, (float) $recap->cash_amount);

        // Guru memverifikasi EOD
        $this->actingAs($admin)->post(route('admin.eod.verify', $recap->id), [
            'teacher_note' => 'Sudah klop',
        ])->assertRedirect();

        $recap->refresh();
        $this->assertEquals($admin->id, $recap->verified_by);

        // Setelah diverifikasi guru: transaksi baru dan revisi EOD ditolak
        $blockedTx = $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $type->id,
            'customer_identifier' => '0123456780',
            'customer_name' => 'Terlambat',
            'amount' => 50000,
        ]);
        $blockedTx->assertSessionHasErrors(['transaction_type_id']);
        $this->assertDatabaseCount('transactions', 1);

        $blockedEod = $this->actingAs($cashier)->post(route('kasir.eod.store'), [
            'actual_bni_balance' => 1000,
            'actual_cash_amount' => 1000,
            'actual_stamp_count' => 0,
        ]);
        $blockedEod->assertSessionHasErrors(['actual_bni_balance']);
        $this->assertEquals(1503000, (float) $recap->fresh()->cash_amount);
    }

    public function test_submitting_eod_automatically_records_checkout_time_for_checked_in_cashier(): void
    {
        $this->travelTo('2026-12-01 07:45:00');
        $cashier = $this->createCashierUser('kasir_eod_out', 'Kasir EOD Pulang');

        $this->actingAs($cashier)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 3000000,
            'opening_cash_balance' => 500000,
        ]);

        $this->actingAs($cashier)->post(route('kasir.attendance.store'), [
            'student_note' => 'Bertugas sampai sore',
        ]);

        $this->travelTo('2026-12-01 15:30:00');
        $this->actingAs($cashier)->post(route('kasir.eod.store'), [
            'actual_bni_balance' => 3000000,
            'actual_cash_amount' => 500000,
            'actual_stamp_count' => 0,
        ])->assertRedirect(route('kasir.eod'));

        $attendance = StaffAttendance::where('user_id', $cashier->id)->firstOrFail();
        $this->assertSame('2026-12-01 07:45:00', $attendance->checked_in_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 15:30:00', $attendance->checked_out_at?->format('Y-m-d H:i:s'));
        $this->assertSame('7j 45m', $attendance->formattedShiftDuration());
    }

    public function test_cashier_cannot_reopen_loket_once_opening_balance_is_recorded_for_today(): void
    {
        $cashier = $this->createCashierUser('kasir_dup_open', 'Kasir Buka Sekali');

        $this->actingAs($cashier)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 4000000,
            'opening_cash_balance' => 300000,
        ])->assertRedirect(route('kasir.dashboard'));

        $recap = DailyRecap::whereDate('recap_date', today())->firstOrFail();
        $recap->update(['bni_balance_remaining' => 3500000]);

        $secondAttempt = $this->actingAs($cashier)->post(route('kasir.opening-balance.store'), [
            'opening_bni_balance' => 9000000,
            'opening_cash_balance' => 100000,
        ]);

        $secondAttempt->assertSessionHasErrors('opening_bni_balance');
        $recap->refresh();
        $this->assertEquals(4000000.0, (float) $recap->opening_bni_balance);
        $this->assertEquals(3500000.0, (float) $recap->bni_balance_remaining);
    }
}

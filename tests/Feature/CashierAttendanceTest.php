<?php

namespace Tests\Feature;

use App\Models\DailyRecap;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function createCashierUser(string $username = 'kasir_att'): User
    {
        $kasirRole = Role::firstOrCreate(['name' => 'Kasir']);

        return User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Presensi',
            'username' => $username,
            'class_group' => 'XI RPL 1',
            'password' => 'secret123',
            'is_active' => true,
        ]);
    }

    public function test_cashier_can_record_and_update_daily_attendance(): void
    {
        $cashier = $this->createCashierUser();
        $this->travelTo('2026-12-01 07:35:00');

        $response = $this->actingAs($cashier)->post(route('kasir.attendance.store'), [
            'student_note' => 'Hadir shift pagi, loket siap.',
        ]);

        $response->assertRedirect(route('kasir.dashboard'));
        $response->assertSessionHas('success', 'Presensi masuk berhasil dicatat pada pukul 07:35 WIB!');

        $attendance = StaffAttendance::where('user_id', $cashier->id)->first();
        $this->assertNotNull($attendance);
        $this->assertSame('2026-12-01 07:35:00', $attendance->checked_in_at?->format('Y-m-d H:i:s'));
        $this->assertNull($attendance->checked_out_at);
        $this->assertSame('Hadir shift pagi, loket siap.', $attendance->student_note);

        // Update catatan pada hari yang sama tidak membuat baris duplikat dan tidak mengubah jam masuk
        $this->travelTo('2026-12-01 09:10:00');
        $updateResponse = $this->actingAs($cashier)->post(route('kasir.attendance.store'), [
            'student_note' => 'Shift pagi berjalan lancar.',
        ]);

        $updateResponse->assertRedirect(route('kasir.dashboard'));
        $this->assertSame(1, StaffAttendance::where('user_id', $cashier->id)->count());

        $attendance->refresh();
        $this->assertSame('2026-12-01 07:35:00', $attendance->checked_in_at?->format('Y-m-d H:i:s'));
        $this->assertSame('Shift pagi berjalan lancar.', $attendance->student_note);
    }

    public function test_cashier_can_record_attendance_without_student_note(): void
    {
        $cashier = $this->createCashierUser();
        $this->travelTo('2026-12-01 07:30:00');

        $response = $this->actingAs($cashier)->post(route('kasir.attendance.store'), [
            'student_note' => '',
        ]);

        $response->assertRedirect(route('kasir.dashboard'));
        $response->assertSessionHas('success', 'Presensi masuk berhasil dicatat pada pukul 07:30 WIB!');

        $attendance = StaffAttendance::where('user_id', $cashier->id)->first();
        $this->assertNotNull($attendance);
        $this->assertSame('2026-12-01 07:30:00', $attendance->checked_in_at?->format('Y-m-d H:i:s'));
        $this->assertNull($attendance->student_note);
    }

    public function test_cashier_cannot_checkout_before_checking_in(): void
    {
        $cashier = $this->createCashierUser();

        $response = $this->actingAs($cashier)->post(route('kasir.attendance.checkout'));

        $response->assertSessionHasErrors(['student_note' => 'Anda belum mencatat presensi masuk hari ini.']);
        $this->assertSame(0, StaffAttendance::count());
    }

    public function test_cashier_can_checkout_and_transactions_are_locked_after_checkout(): void
    {
        config(['app.enforce_shift_gates' => true]);
        $this->travelTo('2026-12-01 07:30:00');

        $cashier = $this->createCashierUser();
        $type = TransactionType::firstOrCreate(
            ['code' => 'setor_tunai_bni'],
            ['name' => 'Setor Tunai BNI', 'is_active' => true]
        );

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 500000,
            'bni_balance_remaining' => 5000000,
            'cash_amount' => 500000,
            'opened_by' => $cashier->id,
            'is_closed' => true,
            'needs_eod_update' => false,
        ]);

        $this->actingAs($cashier)->post(route('kasir.attendance.store'), [
            'student_note' => 'Masuk shift pagi',
        ]);

        $this->travelTo('2026-12-01 12:15:00');
        $checkoutResponse = $this->actingAs($cashier)->post(route('kasir.attendance.checkout'), [
            'student_note' => 'Shift pagi selesai, serah terima ke shift siang.',
        ]);

        $checkoutResponse->assertRedirect(route('kasir.dashboard'));
        $checkoutResponse->assertSessionHas('success', 'Presensi pulang berhasil dicatat pada pukul 12:15 WIB (Durasi shift: 4j 45m).');

        $attendance = StaffAttendance::where('user_id', $cashier->id)->firstOrFail();
        $this->assertSame('2026-12-01 12:15:00', $attendance->checked_out_at?->format('Y-m-d H:i:s'));
        $this->assertSame('4j 45m', $attendance->formattedShiftDuration());

        $blockedTx = $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $type->id,
            'customer_identifier' => '0123456789',
            'customer_name' => 'Nasabah Setelah Pulang',
            'amount' => 100000,
            'admin_fee' => 2500,
        ]);

        $blockedTx->assertSessionHasErrors(['transaction_type_id' => 'Shift Anda hari ini sudah selesai (presensi pulang). Akun dalam mode read-only.']);
        $this->assertDatabaseCount('transactions', 0);

        $blockedNoteEdit = $this->actingAs($cashier)->post(route('kasir.attendance.store'), [
            'student_note' => 'Coba ubah setelah pulang',
        ]);
        $blockedNoteEdit->assertSessionHasErrors(['student_note']);

        $dashboard = $this->actingAs($cashier)->get(route('kasir.dashboard'));
        $dashboard->assertSee('Shift Kasir Hari Ini Selesai');
        $dashboard->assertSee('07:30 WIB');
        $dashboard->assertSee('12:15 WIB');
        $dashboard->assertSee('4j 45m');
        $dashboard->assertSee('Shift Selesai (Sudah Presensi Pulang)');
    }

    public function test_transaction_is_blocked_without_attendance_when_shift_gates_are_enforced(): void
    {
        config(['app.enforce_shift_gates' => true]);

        $cashier = $this->createCashierUser();
        $type = TransactionType::firstOrCreate(
            ['code' => 'setor_tunai_bni'],
            ['name' => 'Setor Tunai BNI', 'is_active' => true]
        );

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 500000,
            'bni_balance_remaining' => 5000000,
            'cash_amount' => 500000,
            'opened_by' => $cashier->id,
            'is_closed' => true,
            'needs_eod_update' => false,
        ]);

        $blocked = $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $type->id,
            'customer_identifier' => '0123456789',
            'customer_name' => 'Nasabah Test',
            'amount' => 100000,
            'admin_fee' => 2500,
        ]);

        $blocked->assertSessionHasErrors(['transaction_type_id']);
        $this->assertDatabaseCount('transactions', 0);

        // Setelah presensi, transaksi berhasil
        $this->actingAs($cashier)->post(route('kasir.attendance.store'), [
            'student_note' => 'Sudah absen pagi',
        ]);

        $allowed = $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $type->id,
            'customer_identifier' => '0123456789',
            'customer_name' => 'Nasabah Test',
            'amount' => 100000,
            'admin_fee' => 2500,
        ]);

        $allowed->assertRedirect(route('kasir.dashboard'));
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_dashboard_shows_attendance_prompt_before_clock_in_and_note_after(): void
    {
        $this->travelTo('2026-12-01 08:00:00');
        $cashier = $this->createCashierUser();

        $before = $this->actingAs($cashier)->get(route('kasir.dashboard'));
        $before->assertSee('Presensi Shift Anda Belum Tercatat Hari Ini');
        $before->assertSee('Catat Presensi Sekarang');

        $this->actingAs($cashier)->post(route('kasir.attendance.store'), [
            'student_note' => 'Shift Siang Lancar',
        ]);

        $after = $this->actingAs($cashier)->get(route('kasir.dashboard'));
        $after->assertSee('Presensi Shift Hari Ini Tercatat');
        $after->assertSee('08:00 WIB');
        $after->assertSee('Shift Siang Lancar');
        $after->assertSee('Presensi Pulang');
    }

    public function test_active_cashier_quota_blocks_excess_check_in_until_someone_checks_out(): void
    {
        $this->travelTo('2026-12-01 08:00:00');
        Setting::setValue(Setting::MAX_DAILY_CASHIERS, '3');

        $cashier1 = $this->createCashierUser('kasir_q1');
        $cashier2 = $this->createCashierUser('kasir_q2');
        $cashier3 = $this->createCashierUser('kasir_q3');
        $cashier4 = $this->createCashierUser('kasir_q4');

        foreach ([$cashier1, $cashier2, $cashier3] as $cashier) {
            $this->actingAs($cashier)
                ->post(route('kasir.attendance.store'), ['student_note' => 'Masuk'])
                ->assertRedirect(route('kasir.dashboard'));
        }

        // Kasir ke-4 tetap bisa login/buka dashboard, tapi melihat status kuota penuh & tidak bisa presensi masuk
        $this->actingAs($cashier4)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Kuota Kasir Bertugas Saat Ini Penuh');

        $this->actingAs($cashier4)
            ->post(route('kasir.attendance.store'), ['student_note' => 'Ikut jaga'])
            ->assertSessionHasErrors(['student_note']);

        $this->assertDatabaseMissing('staff_attendances', [
            'user_id' => $cashier4->id,
        ]);

        // Setelah kasir ke-1 presensi pulang, slot terbuka untuk kasir ke-4
        $this->actingAs($cashier1)
            ->post(route('kasir.attendance.checkout'))
            ->assertRedirect(route('kasir.dashboard'));

        $this->actingAs($cashier4)
            ->post(route('kasir.attendance.store'), ['student_note' => 'Shift pengganti'])
            ->assertRedirect(route('kasir.dashboard'));

        $this->assertDatabaseHas('staff_attendances', [
            'user_id' => $cashier4->id,
        ]);
    }

    public function test_cashier_without_active_shift_is_read_only_except_receipt_and_password(): void
    {
        $this->travelTo('2026-12-01 08:00:00');
        config(['app.enforce_shift_gates' => true]);

        $readOnlyCashier = $this->createCashierUser('kasir_ro');

        // Halaman GET tetap dapat diakses
        $this->actingAs($readOnlyCashier)->get(route('kasir.dashboard'))->assertOk();
        $this->actingAs($readOnlyCashier)->get(route('kasir.transactions'))->assertOk();
        $this->actingAs($readOnlyCashier)->get(route('kasir.stamps'))->assertOk()->assertSee('Mode Read-Only');
        $this->actingAs($readOnlyCashier)->get(route('kasir.eod'))->assertOk()->assertSee('Mode Read-Only');
        $this->actingAs($readOnlyCashier)->get(route('kasir.password'))->assertOk();

        // Ganti password tetap diizinkan
        $this->actingAs($readOnlyCashier)->put(route('kasir.password.update'), [
            'current_password' => 'secret123',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertRedirect(route('kasir.password'));

        // Semua aksi tulis operasional ditolak
        $this->actingAs($readOnlyCashier)
            ->post(route('kasir.opening-balance.store'), ['opening_bni_balance' => 1000000])
            ->assertSessionHasErrors(['opening_bni_balance']);

        $this->actingAs($readOnlyCashier)
            ->post(route('kasir.stamps.store'), ['record_date' => '2026-12-01', 'quantity_purchased' => 5])
            ->assertSessionHasErrors(['quantity_purchased']);

        $this->actingAs($readOnlyCashier)
            ->post(route('kasir.mutations.store'), ['type' => 'topup_bni', 'amount' => 50000])
            ->assertSessionHasErrors(['amount']);

        $this->actingAs($readOnlyCashier)
            ->post(route('kasir.eod.store'), ['actual_bni_balance' => 0, 'actual_cash_amount' => 0, 'actual_stamp_count' => 0])
            ->assertSessionHasErrors(['actual_bni_balance']);

        $this->assertDatabaseCount('daily_recaps', 0);
        $this->assertDatabaseCount('stamp_duty_records', 0);
        $this->assertDatabaseCount('balance_mutations', 0);
    }

    public function test_new_cashier_cannot_check_in_after_eod_verified_but_active_cashier_can_check_out(): void
    {
        $this->travelTo('2026-12-05 12:30:00');

        $guruRole = Role::firstOrCreate(['name' => 'Guru']);
        $guru = User::create([
            'role_id' => $guruRole->id,
            'full_name' => 'Guru Pembimbing',
            'username' => 'guru_eod_lock',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $cashier1 = $this->createCashierUser('kasir_eod_1');
        $cashier2 = $this->createCashierUser('kasir_eod_2');

        // Kasir 1 sudah presensi masuk sebelum EOD diverifikasi
        $this->actingAs($cashier1)
            ->post(route('kasir.attendance.store'), ['student_note' => 'Shift pagi'])
            ->assertRedirect(route('kasir.dashboard'));

        // EOD hari ini sudah ditutup dan diverifikasi oleh Guru
        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 5000000,
            'bni_balance_remaining' => 5000000,
            'cash_amount' => 1000000,
            'stamp_remaining_value' => 0,
            'system_bni_balance' => 5000000,
            'system_cash_amount' => 1000000,
            'system_stamp_count' => 0,
            'total' => 6000000,
            'recorded_by' => $cashier1->id,
            'verified_by' => $guru->id,
            'is_closed' => true,
            'needs_eod_update' => false,
        ]);

        // Kasir 2 (belum presensi) melihat banner terkunci tanpa tombol Catat Presensi Sekarang dan modal tetap hidden
        $this->actingAs($cashier2)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Presensi Masuk Ditutup (EOD Terverifikasi)')
            ->assertSee('id="attendanceModal" class="fixed inset-0 z-50 flex items-center justify-center hidden', false)
            ->assertDontSee('Catat Presensi Sekarang');

        // Kasir 2 ditolak jika mencoba POST presensi masuk
        $this->actingAs($cashier2)
            ->post(route('kasir.attendance.store'), ['student_note' => 'Telat masuk'])
            ->assertSessionHasErrors(['student_note']);

        $this->assertDatabaseMissing('staff_attendances', [
            'user_id' => $cashier2->id,
        ]);

        // Kasir 1 yang sudah presensi masuk tetap bisa presensi pulang secara manual
        $this->actingAs($cashier1)
            ->post(route('kasir.attendance.checkout'))
            ->assertRedirect(route('kasir.dashboard'));

        $this->assertNotNull(
            StaffAttendance::where('user_id', $cashier1->id)->first()?->checked_out_at
        );
    }

    public function test_last_active_cashier_cannot_checkout_when_eod_not_submitted_or_needs_update(): void
    {
        $this->travelTo('2026-12-01 08:00:00');
        $cashier = $this->createCashierUser('kasir_eod_guard');

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 500000,
            'bni_balance_remaining' => 5000000,
            'cash_amount' => 500000,
            'opened_by' => $cashier->id,
            'is_closed' => false,
        ]);

        $this->actingAs($cashier)
            ->post(route('kasir.attendance.store'), ['student_note' => 'Shift sendiri'])
            ->assertRedirect(route('kasir.dashboard'));

        // 1. EOD belum dikirim -> tombol disabled dan POST checkout ditolak
        $this->actingAs($cashier)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Kirim laporan EOD terlebih dahulu sebelum melakukan presensi pulang.')
            ->assertDontSee('onclick="openCheckoutModal()"', false);

        $this->actingAs($cashier)
            ->post(route('kasir.attendance.checkout'))
            ->assertSessionHasErrors(['student_note']);

        $this->assertNull(
            StaffAttendance::where('user_id', $cashier->id)->first()?->checked_out_at
        );

        // 2. Kirim EOD -> needs_eod_update = false, lalu tandai needs_eod_update = true
        $this->actingAs($cashier)
            ->post(route('kasir.eod.store'), [
                'actual_bni_balance' => 5000000,
                'actual_cash_amount' => 500000,
                'actual_stamp_count' => 0,
            ])
            ->assertRedirect(route('kasir.eod'));

        DailyRecap::markNeedsEodUpdateForDate(today(), [
            'action' => 'transaksi_baru',
            'title' => 'Transaksi baru',
        ]);

        $this->actingAs($cashier)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Perlu Update EOD')
            ->assertDontSee('onclick="openCheckoutModal()"', false);

        $this->actingAs($cashier)
            ->post(route('kasir.attendance.checkout'))
            ->assertSessionHasErrors(['student_note']);

        $this->assertNull(
            StaffAttendance::where('user_id', $cashier->id)->first()?->checked_out_at
        );

        // 3. Perbarui EOD -> needs_eod_update kembali false, kasir boleh presensi pulang
        $this->actingAs($cashier)
            ->post(route('kasir.eod.store'), [
                'actual_bni_balance' => 5000000,
                'actual_cash_amount' => 500000,
                'actual_stamp_count' => 0,
            ])
            ->assertRedirect(route('kasir.eod'));

        $this->actingAs($cashier)
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('onclick="openCheckoutModal()"', false);

        $this->actingAs($cashier)
            ->post(route('kasir.attendance.checkout'))
            ->assertRedirect(route('kasir.dashboard'));

        $this->assertNotNull(
            StaffAttendance::where('user_id', $cashier->id)->first()?->checked_out_at
        );
    }

    public function test_multiple_active_cashiers_allow_first_cashier_to_checkout_before_eod(): void
    {
        $this->travelTo('2026-12-01 08:00:00');
        $cashierA = $this->createCashierUser('kasir_a');
        $cashierB = $this->createCashierUser('kasir_b');

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 500000,
            'bni_balance_remaining' => 5000000,
            'cash_amount' => 500000,
            'opened_by' => $cashierA->id,
            'is_closed' => false,
        ]);

        $this->actingAs($cashierA)->post(route('kasir.attendance.store'))->assertRedirect(route('kasir.dashboard'));
        $this->actingAs($cashierB)->post(route('kasir.attendance.store'))->assertRedirect(route('kasir.dashboard'));

        // Kasir A boleh pulang lebih dulu walau EOD belum dikirim
        $this->actingAs($cashierA)
            ->post(route('kasir.attendance.checkout'))
            ->assertRedirect(route('kasir.dashboard'));

        $this->assertNotNull(
            StaffAttendance::where('user_id', $cashierA->id)->first()?->checked_out_at
        );

        // Sekarang Kasir B menjadi kasir aktif terakhir -> diblokir sampai EOD dikirim
        $this->actingAs($cashierB)
            ->post(route('kasir.attendance.checkout'))
            ->assertSessionHasErrors(['student_note']);

        $this->assertNull(
            StaffAttendance::where('user_id', $cashierB->id)->first()?->checked_out_at
        );

        $this->actingAs($cashierB)
            ->post(route('kasir.eod.store'), [
                'actual_bni_balance' => 5000000,
                'actual_cash_amount' => 500000,
                'actual_stamp_count' => 0,
            ])
            ->assertRedirect(route('kasir.eod'));

        $this->actingAs($cashierB)
            ->post(route('kasir.attendance.checkout'))
            ->assertRedirect(route('kasir.dashboard'));

        $this->assertNotNull(
            StaffAttendance::where('user_id', $cashierB->id)->first()?->checked_out_at
        );
    }

    public function test_last_cashier_can_checkout_when_opening_balance_not_opened_today(): void
    {
        $this->travelTo('2026-12-01 08:00:00');
        $cashier = $this->createCashierUser('kasir_no_open');

        $this->actingAs($cashier)
            ->post(route('kasir.attendance.store'))
            ->assertRedirect(route('kasir.dashboard'));

        $this->actingAs($cashier)
            ->post(route('kasir.attendance.checkout'))
            ->assertRedirect(route('kasir.dashboard'));

        $this->assertNotNull(
            StaffAttendance::where('user_id', $cashier->id)->first()?->checked_out_at
        );
    }
}

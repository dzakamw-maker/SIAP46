<?php

namespace Tests\Feature;

use App\Models\DailyRecap;
use App\Models\Role;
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

        $blockedTx->assertSessionHasErrors(['transaction_type_id' => 'Anda sudah melakukan presensi pulang hari ini. Transaksi baru tidak dapat diproses.']);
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
}

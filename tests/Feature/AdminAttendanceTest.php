<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function createAdminUser(): User
    {
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);

        return User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Guru Pembimbing',
            'username' => 'admin_att',
            'password' => 'secret123',
            'is_active' => true,
        ]);
    }

    private function createCashierUser(): User
    {
        $kasirRole = Role::firstOrCreate(['name' => 'Kasir']);

        return User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Siswa Kasir',
            'username' => 'kasir_att',
            'class_group' => 'XI AKL 1',
            'password' => 'secret123',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_student_and_teacher_notes_on_attendance(): void
    {
        $admin = $this->createAdminUser();
        $cashier = $this->createCashierUser();

        $attendance = StaffAttendance::create([
            'attendance_date' => today(),
            'user_id' => $cashier->id,
            'student_note' => 'Typo shift pgi',
            'teacher_note' => null,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.attendance.update', $attendance->id), [
            'student_note' => 'Shift pagi lancar',
            'teacher_note' => 'Sudah dicek guru, rapi.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $attendance->refresh();
        $this->assertEquals('Shift pagi lancar', $attendance->student_note);
        $this->assertEquals('Sudah dicek guru, rapi.', $attendance->teacher_note);
    }

    public function test_non_admin_cannot_update_attendance_notes(): void
    {
        $cashier = $this->createCashierUser();

        $attendance = StaffAttendance::create([
            'attendance_date' => today(),
            'user_id' => $cashier->id,
            'student_note' => 'Catatan awal',
        ]);

        $response = $this->actingAs($cashier)->put(route('admin.attendance.update', $attendance->id), [
            'student_note' => 'Diubah sendiri',
            'teacher_note' => 'Diisi sendiri',
        ]);

        $response->assertStatus(403);
        $attendance->refresh();
        $this->assertEquals('Catatan awal', $attendance->student_note);
        $this->assertNull($attendance->teacher_note);
    }

    public function test_admin_can_update_shift_times_and_rejects_invalid_time_order(): void
    {
        $admin = $this->createAdminUser();
        $cashier = $this->createCashierUser();

        $attendance = StaffAttendance::create([
            'attendance_date' => '2026-12-01',
            'user_id' => $cashier->id,
            'checked_in_at' => '2026-12-01 07:40:00',
            'checked_out_at' => null,
            'student_note' => 'Lupa klik pulang',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.attendance.update', $attendance->id), [
            'checked_in_time' => '07:30',
            'checked_out_time' => '12:45',
            'student_note' => 'Shift pagi selesai',
            'teacher_note' => 'Jam pulang dilengkapi guru.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $attendance->refresh();
        $this->assertSame('2026-12-01 07:30:00', $attendance->checked_in_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 12:45:00', $attendance->checked_out_at?->format('Y-m-d H:i:s'));
        $this->assertSame('5j 15m', $attendance->formattedShiftDuration());

        // Jam pulang lebih awal dari jam masuk ditolak
        $invalidOrder = $this->actingAs($admin)->put(route('admin.attendance.update', $attendance->id), [
            'checked_in_time' => '13:00',
            'checked_out_time' => '12:00',
        ]);
        $invalidOrder->assertSessionHasErrors(['checked_out_time' => 'Jam pulang tidak boleh lebih awal dari jam masuk.']);

        // Jam pulang tanpa jam masuk ditolak
        $missingCheckIn = $this->actingAs($admin)->put(route('admin.attendance.update', $attendance->id), [
            'checked_in_time' => '',
            'checked_out_time' => '12:00',
        ]);
        $missingCheckIn->assertSessionHasErrors(['checked_out_time' => 'Jam masuk harus diisi terlebih dahulu sebelum mengisi jam pulang.']);

        $attendance->refresh();
        $this->assertSame('2026-12-01 07:30:00', $attendance->checked_in_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 12:45:00', $attendance->checked_out_at?->format('Y-m-d H:i:s'));
    }

    public function test_admin_can_update_stamp_selling_and_cost_prices(): void
    {
        $admin = $this->createAdminUser();
        $cashier = $this->createCashierUser();

        $response = $this->actingAs($admin)->post(route('admin.settings.stamp-prices'), [
            'stamp_selling_price' => 12000,
            'stamp_cost_price' => 10500,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals(12000, Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000));
        $this->assertEquals(10500, Setting::getInt(Setting::STAMP_COST_PRICE, 10000));

        // Pastikan halaman Stok Materai admin, EOD kasir, dan landing page menampilkan harga baru
        $this->actingAs($admin)->get(route('admin.stamps'))
            ->assertStatus(200)
            ->assertSee('value="12000"', false)
            ->assertSee('value="10500"', false);

        $this->actingAs($cashier)->get(route('kasir.eod'))
            ->assertStatus(200)
            ->assertSee('10.500');

        auth()->logout();
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('12.000');
    }

    public function test_admin_cannot_set_stamp_selling_price_lower_than_cost_price(): void
    {
        $admin = $this->createAdminUser();

        Setting::setValue(Setting::STAMP_SELLING_PRICE, 11000);
        Setting::setValue(Setting::STAMP_COST_PRICE, 10000);

        $response = $this->actingAs($admin)->from(route('admin.stamps'))
            ->post(route('admin.settings.stamp-prices'), [
                'stamp_selling_price' => 9000,
                'stamp_cost_price' => 10000,
            ]);

        $response->assertRedirect(route('admin.stamps'));
        $response->assertSessionHasErrors('stamp_selling_price');

        $this->assertEquals(11000, Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000));
        $this->assertEquals(10000, Setting::getInt(Setting::STAMP_COST_PRICE, 10000));
    }

    public function test_admin_can_set_stamp_selling_price_equal_to_cost_price(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->from(route('admin.stamps'))
            ->post(route('admin.settings.stamp-prices'), [
                'stamp_selling_price' => 10000,
                'stamp_cost_price' => 10000,
            ]);

        $response->assertRedirect(route('admin.stamps'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertEquals(10000, Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000));
        $this->assertEquals(10000, Setting::getInt(Setting::STAMP_COST_PRICE, 10000));
    }
}

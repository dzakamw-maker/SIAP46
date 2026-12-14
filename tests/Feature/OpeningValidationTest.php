<?php

namespace Tests\Feature;

use App\Models\DailyRecap;
use App\Models\Role;
use App\Models\StaffAttendance;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpeningValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function createUserWithRole(string $roleName, string $username, string $fullName): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);

        return User::create([
            'role_id' => $role->id,
            'full_name' => $fullName,
            'username' => $username,
            'password' => 'secret123',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_validate_opening_balance_as_is(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_val', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_val', 'Siswa Kasir');

        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 1500000,
            'bni_balance_remaining' => 5000000,
            'cash_amount' => 1500000,
            'opened_by' => $cashier->id,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.eod.verify-opening', $recap), [
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 1500000,
            'opening_verification_note' => 'Sesuai fisik laci',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $recap->refresh();
        $this->assertSame($admin->id, $recap->opening_verified_by);
        $this->assertNotNull($recap->opening_verified_at);
        $this->assertSame('Sesuai fisik laci', $recap->opening_verification_note);
        $this->assertFalse((bool) $recap->needs_eod_update);
    }

    public function test_admin_can_correct_opening_balance_and_update_opener_attendance_note(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_corr', 'Guru Korektor');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_corr', 'Siswa Pembuka');

        $attendance = StaffAttendance::create([
            'attendance_date' => today(),
            'user_id' => $cashier->id,
            'checked_in_at' => now()->setTime(7, 15),
            'student_note' => 'Masuk shift pagi',
        ]);

        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 4500000,
            'opening_cash_balance' => 1000000,
            'bni_balance_remaining' => 4500000,
            'cash_amount' => 1000000,
            'opened_by' => $cashier->id,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.eod.verify-opening', $recap), [
            'opening_bni_balance' => 4750000,
            'opening_cash_balance' => 1250000,
            'opening_verification_note' => 'Koreksi salah ketik kasir',
            'attendance_teacher_note' => 'Hadir tepat waktu',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $recap->refresh();
        $attendance->refresh();

        $this->assertEquals(4750000.0, (float) $recap->opening_bni_balance);
        $this->assertEquals(1250000.0, (float) $recap->opening_cash_balance);
        $this->assertEquals(4750000.0, (float) $recap->bni_balance_remaining);
        $this->assertEquals(1250000.0, (float) $recap->cash_amount);
        $this->assertSame($admin->id, $recap->opening_verified_by);
        $this->assertSame('Koreksi salah ketik kasir', $recap->opening_verification_note);
        $this->assertSame('Hadir tepat waktu', $attendance->teacher_note);
    }

    public function test_correcting_opening_balance_after_closed_eod_marks_needs_eod_update(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_eod', 'Guru EOD');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_eod', 'Siswa EOD');

        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 3000000,
            'opening_cash_balance' => 500000,
            'bni_balance_remaining' => 2800000,
            'cash_amount' => 700000,
            'opened_by' => $cashier->id,
            'recorded_by' => $cashier->id,
            'is_closed' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.eod.verify-opening', $recap), [
            'opening_bni_balance' => 3100000,
            'opening_cash_balance' => 500000,
        ]);

        $response->assertRedirect();
        $recap->refresh();

        $this->assertTrue((bool) $recap->needs_eod_update);
        $this->assertNotEmpty($recap->pending_eod_changes);
        $this->assertSame('opening_adjusted', $recap->pending_eod_changes[0]['action']);
    }

    public function test_admin_cannot_validate_opening_when_eod_is_already_verified(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_lock', 'Guru Lock');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_lock', 'Siswa Lock');

        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 2000000,
            'opening_cash_balance' => 500000,
            'opened_by' => $cashier->id,
            'is_closed' => true,
            'verified_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.eod.verify-opening', $recap), [
            'opening_bni_balance' => 2100000,
            'opening_cash_balance' => 500000,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('opening');
        $this->assertEquals(2000000.0, (float) $recap->fresh()->opening_bni_balance);
    }

    public function test_cashier_cannot_access_opening_validation_endpoint(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_unauth', 'Siswa Biasa');

        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 1000000,
            'opening_cash_balance' => 200000,
            'opened_by' => $cashier->id,
        ]);

        $response = $this->actingAs($cashier)->post(route('admin.eod.verify-opening', $recap), [
            'opening_bni_balance' => 1000000,
            'opening_cash_balance' => 200000,
        ]);

        $response->assertForbidden();
    }
}

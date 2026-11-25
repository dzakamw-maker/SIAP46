<?php

namespace Tests\Feature;

use App\Models\Role;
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
}

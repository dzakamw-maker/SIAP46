<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailyRecap;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DummyDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DummyDataSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Membuat data user asli tiruan untuk lingkungan pengujian terisolasi.
     *
     * @return array{admin: User, kelas_x: array<int, User>, mplb_xi: array<int, User>, inactive: User}
     */
    private function createRealSchoolUsers(int $perClass = 5): array
    {
        $adminRole = Role::create(['name' => 'Admin', 'description' => 'Administrator / Guru']);
        $kasirRole = Role::create(['name' => 'Kasir', 'description' => 'Siswa / Kasir BNI']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Nurafia Kuraini',
            'username' => 'nurafia',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $kelasX = [];
        for ($i = 1; $i <= $perClass; $i++) {
            $nis = '1261149'.$i;
            $kelasX[] = User::create([
                'role_id' => $kasirRole->id,
                'full_name' => 'Siswa Kelas X '.$i,
                'student_number' => $nis,
                'class_group' => 'Kelas X',
                'username' => $nis,
                'password' => $nis,
                'is_active' => true,
            ]);
        }

        $mplbXi = [];
        for ($i = 1; $i <= $perClass; $i++) {
            $nis = '1251081'.$i;
            $mplbXi[] = User::create([
                'role_id' => $kasirRole->id,
                'full_name' => 'Siswa MPLB XI '.$i,
                'student_number' => $nis,
                'class_group' => 'MPLB XI-1',
                'username' => $nis,
                'password' => $nis,
                'is_active' => true,
            ]);
        }

        $inactive = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Siswa Nonaktif',
            'student_number' => '12519999',
            'class_group' => 'MPLB XI-1',
            'username' => '12519999',
            'password' => '12519999',
            'is_active' => false,
        ]);

        return [
            'admin' => $admin,
            'kelas_x' => $kelasX,
            'mplb_xi' => $mplbXi,
            'inactive' => $inactive,
        ];
    }

    public function test_preserves_existing_users_and_roles_without_creating_fake_accounts(): void
    {
        $users = $this->createRealSchoolUsers(2);
        $expectedUserCount = User::count();
        $expectedRoleCount = Role::count();

        $this->seed(DummyDataSeeder::class);

        $this->assertSame($expectedUserCount, User::count());
        $this->assertSame($expectedRoleCount, Role::count());
        $this->assertDatabaseMissing('users', ['username' => 'agus_setiawan']);
        $this->assertDatabaseMissing('staff_attendances', ['user_id' => $users['inactive']->id]);
        $this->assertDatabaseMissing('transactions', ['cashier_id' => $users['inactive']->id]);
    }

    public function test_throws_exception_when_no_active_cashier_exists(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Guru',
            'username' => 'admin_guru',
            'password' => 'password123',
            'is_active' => true,
        ]);

        User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Nonaktif',
            'username' => 'kasir_off',
            'password' => 'password123',
            'is_active' => false,
        ]);

        $this->expectException(RuntimeException::class);

        $this->seed(DummyDataSeeder::class);
    }

    public function test_populates_consistent_operational_data_and_today_open_loket(): void
    {
        $users = $this->createRealSchoolUsers(5);
        Setting::setValue(Setting::STAMP_SELLING_PRICE, 11000);
        Setting::setValue(Setting::STAMP_COST_PRICE, 10000);

        $this->seed(DummyDataSeeder::class);

        $this->assertSame(50, Transaction::count());
        $this->assertSame(18, Transaction::distinct('transaction_type_id')->count('transaction_type_id'));
        $this->assertSame(38, StaffAttendance::count());
        $this->assertSame(20, DailyRecap::count());
        $this->assertSame(8, StampDutyRecord::count());
        $this->assertSame(29, Customer::count());
        $this->assertTrue(Customer::where('is_default', true)->exists());
        $this->assertTrue(Customer::where('is_default', false)->exists());

        $latestStamp = StampDutyRecord::latest('id')->first();
        $this->assertNotNull($latestStamp);
        $this->assertSame(99, $latestStamp->remaining_stock);

        $todayRecap = DailyRecap::whereDate('recap_date', today())->first();
        $this->assertNotNull($todayRecap);
        $this->assertFalse($todayRecap->is_closed);
        $this->assertNull($todayRecap->recorded_by);
        $this->assertNull($todayRecap->verified_by);
        $this->assertSame($users['kelas_x'][0]->id, $todayRecap->opened_by);
        $this->assertSame(9985000.0, (float) $todayRecap->opening_bni_balance);
        $this->assertSame(8135000.0, (float) $todayRecap->bni_balance_remaining);

        $todayTxNumbers = Transaction::whereDate('transaction_date', today())
            ->orderBy('id')
            ->pluck('transaction_number')
            ->all();
        $this->assertSame([1, 2, 3], $todayTxNumbers);

        $todayAttendanceUserIds = StaffAttendance::whereDate('attendance_date', today())
            ->orderBy('id')
            ->pluck('user_id')
            ->all();
        $this->assertSame([$users['kelas_x'][0]->id, $users['mplb_xi'][0]->id], $todayAttendanceUserIds);

        $this->assertSame(16, DailyRecap::whereNotNull('verified_by')->count());
        $this->assertSame(3, DailyRecap::where('is_closed', true)->whereNull('verified_by')->count());

        $discrepancyRecap = DailyRecap::whereDate('recap_date', today()->subDays(2))->first();
        $this->assertNotNull($discrepancyRecap);
        $this->assertStringContainsString('Selisih kurang kas fisik Rp 5.000', (string) $discrepancyRecap->notes);
    }

    public function test_is_idempotent_and_all_admin_and_cashier_pages_render_without_error(): void
    {
        $users = $this->createRealSchoolUsers(3);

        $this->seed(DummyDataSeeder::class);
        $this->seed(DummyDataSeeder::class);

        $this->assertSame(50, Transaction::count());
        $this->assertSame(20, DailyRecap::count());
        $this->assertSame(8, StampDutyRecord::count());

        $this->actingAs($users['admin'])
            ->get(route('admin.dashboard'))
            ->assertSee('8.135.000')
            ->assertSee('2 / 3 Siswa');

        $this->actingAs($users['admin'])
            ->get(route('admin.transactions', ['page' => 2]))
            ->assertOk();

        $this->actingAs($users['admin'])
            ->get(route('admin.attendance', ['page' => 2]))
            ->assertOk();

        $this->actingAs($users['admin'])
            ->getJson(route('admin.eod', ['verification_status' => 'pending']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertSee('Selisih kurang kas fisik Rp 5.000');

        $this->actingAs($users['kelas_x'][0])
            ->get(route('kasir.dashboard'))
            ->assertSee('Loket Hari Ini Aktif')
            ->assertSee('Proses Transaksi');

        $this->assertSame(8, StampDutyRecord::count());
        $this->assertSame(99, StampDutyRecord::latest('id')->value('remaining_stock'));

        $this->actingAs($users['kelas_x'][0])
            ->get(route('kasir.eod'))
            ->assertSee('8.135.000');

        $this->actingAs($users['kelas_x'][0])
            ->get(route('kasir.stamps'))
            ->assertSee('99');

        $this->actingAs($users['kelas_x'][2])
            ->get(route('kasir.dashboard'))
            ->assertSee('Isi Presensi Dahulu');
    }
}

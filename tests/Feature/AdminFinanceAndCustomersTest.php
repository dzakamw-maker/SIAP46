<?php

namespace Tests\Feature;

use App\Models\BalanceMutation;
use App\Models\Customer;
use App\Models\DailyRecap;
use App\Models\Role;
use App\Models\Setting;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminFinanceAndCustomersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function createUserWithRole(string $roleName, string $username): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);

        return User::create([
            'role_id' => $role->id,
            'full_name' => $roleName.' User',
            'username' => $username,
            'password' => 'secret123',
            'is_active' => true,
        ]);
    }

    public function test_admin_dashboard_uses_dynamic_cashier_quota_setting(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_quota');

        $resp = $this->actingAs($admin)->post(route('admin.settings.max-cashiers'), [
            'max_daily_cashiers' => 5,
        ]);
        $resp->assertRedirect(route('admin.attendance'));
        $this->assertSame(5, Setting::getInt(Setting::MAX_DAILY_CASHIERS, 3));

        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee('/ 5 Siswa');
    }

}

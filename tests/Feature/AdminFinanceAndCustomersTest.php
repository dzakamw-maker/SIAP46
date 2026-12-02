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

    public function test_finance_report_computes_profits_handles_mutations_and_exports_excel_and_pdf(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_fin');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_fin');

        Setting::setValue(Setting::STAMP_COST_PRICE, '10000');
        Setting::setValue(Setting::STAMP_SELLING_PRICE, '11000');

        $setorType = TransactionType::firstOrCreate(
            ['code' => 'setor_tunai_bni'],
            ['name' => 'Setor Tunai BNI', 'default_admin_fee' => 2500, 'is_active' => true]
        );
        $materaiType = TransactionType::firstOrCreate(
            ['code' => 'pembelian_materai'],
            ['name' => 'Pembelian Materai 10000', 'default_admin_fee' => 0, 'is_active' => true]
        );
        $customer = Customer::create([
            'transaction_type_id' => $setorType->id,
            'customer_identifier' => '33221100',
            'customer_name' => 'Ahmad Finance',
            'is_default' => true,
        ]);

        Transaction::create([
            'transaction_number' => 1,
            'transaction_date' => today(),
            'transaction_type_id' => $setorType->id,
            'customer_id' => $customer->id,
            'amount' => 100000,
            'admin_fee' => 2500,
            'total_payment' => 102500,
            'cashier_id' => $cashier->id,
        ]);

        Transaction::create([
            'transaction_number' => 2,
            'transaction_date' => today(),
            'transaction_type_id' => $materaiType->id,
            'customer_id' => $customer->id,
            'amount' => 22000,
            'admin_fee' => 0,
            'total_payment' => 22000,
            'cashier_id' => $cashier->id,
        ]);

        StampDutyRecord::create([
            'record_date' => today(),
            'quantity_purchased' => 10,
            'quantity_sold' => 0,
            'remaining_stock' => 10,
            'amount' => 100000,
            'cashier_id' => $cashier->id,
            'notes' => 'Restock pagi',
        ]);
        StampDutyRecord::create([
            'record_date' => today(),
            'quantity_purchased' => 0,
            'quantity_sold' => 2,
            'remaining_stock' => 8,
            'amount' => 22000,
            'cashier_id' => $cashier->id,
            'notes' => 'Penjualan Materai 2 pcs (Transaksi #2)',
        ]);

        $page = $this->actingAs($admin)->get(route('admin.finance'));
        $page->assertStatus(200);
        $page->assertSee('Rp 4.500');
        $page->assertSee('Rp 2.500');
        $page->assertSee('Rp 2.000');

        // Catat mutasi oleh admin
        $mutResp = $this->actingAs($admin)->post(route('admin.mutations.store'), [
            'mutation_date' => today()->toDateString(),
            'type' => BalanceMutation::TYPE_DEPOSIT_CASH_TO_BNI,
            'amount' => 300000,
            'notes' => 'Setoran kas loket',
        ]);
        $mutResp->assertRedirect(route('admin.finance'));

        $mutation = BalanceMutation::first();
        $this->assertNotNull($mutation);
        $this->assertEquals(300000.0, (float) $mutation->bni_delta);
        $this->assertEquals(-300000.0, (float) $mutation->cash_delta);

        // Export Excel & PDF
        $excelResp = $this->actingAs($admin)->get(route('admin.finance.export', 'excel'));
        $excelResp->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $excelResp->headers->get('Content-Type'));

        $pdfResp = $this->actingAs($admin)->get(route('admin.finance.export', 'pdf'));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));

        // EOD terkunci memblokir hapus mutasi, EOD belum terkunci mengizinkan hapus
        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 500000,
            'bni_balance_remaining' => 800000,
            'is_closed' => true,
            'verified_by' => $admin->id,
        ]);

        $this->actingAs($admin)->delete(route('admin.mutations.destroy', $mutation->id))
            ->assertRedirect(route('admin.finance'));
        $this->assertDatabaseHas('balance_mutations', ['id' => $mutation->id]);

        $recap->update(['verified_by' => null, 'is_closed' => false]);

        $this->actingAs($admin)->delete(route('admin.mutations.destroy', $mutation->id))
            ->assertRedirect(route('admin.finance'));
        $this->assertDatabaseMissing('balance_mutations', ['id' => $mutation->id]);
    }

    public function test_stamps_audit_filters_and_exports_work(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_stamps');

        StampDutyRecord::create([
            'record_date' => today(),
            'quantity_purchased' => 20,
            'quantity_sold' => 0,
            'remaining_stock' => 20,
            'amount' => 200000,
            'notes' => 'Restock Awal Audit',
        ]);
        StampDutyRecord::create([
            'record_date' => today(),
            'quantity_purchased' => 0,
            'quantity_sold' => 3,
            'remaining_stock' => 17,
            'amount' => 33000,
            'notes' => 'Penjualan Audit Materai',
        ]);

        $filtered = $this->actingAs($admin)->get(route('admin.stamps', ['movement_type' => 'restock']));
        $filtered->assertStatus(200);
        $filtered->assertSee('Restock Awal Audit');
        $filtered->assertDontSee('Penjualan Audit Materai');

        $this->actingAs($admin)->get(route('admin.stamps.export', 'excel'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.stamps.export', 'pdf'))->assertStatus(200);
    }

}

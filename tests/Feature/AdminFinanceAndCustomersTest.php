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

    public function test_admin_and_kasir_panels_are_strictly_isolated_by_role(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_main');
        $kasir = $this->createUserWithRole('Kasir', 'kasir_only');
        $legacyGuru = $this->createUserWithRole('Guru', 'legacy_guru');

        // Admin hanya boleh akses / dan /admin/*, ditolak di /kasir/*
        $this->actingAs($admin)->get(route('home'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.finance'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.stamps'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.customers'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.users'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.password'))->assertStatus(200);

        $this->actingAs($admin)->get(route('kasir.dashboard'))->assertStatus(403);
        $this->actingAs($admin)->get(route('kasir.eod'))->assertStatus(403);
        $this->actingAs($admin)->get(route('kasir.stamps'))->assertStatus(403);
        $this->actingAs($admin)->get(route('kasir.password'))->assertStatus(403);
        $this->actingAs($admin)->post(route('kasir.transactions.store'), [])->assertStatus(403);

        // Kasir hanya boleh akses / dan /kasir/*, ditolak di /admin/*
        $this->actingAs($kasir)->get(route('home'))->assertStatus(200);
        $this->actingAs($kasir)->get(route('kasir.dashboard'))->assertStatus(200);
        $this->actingAs($kasir)->get(route('kasir.eod'))->assertStatus(200);
        $this->actingAs($kasir)->get(route('kasir.stamps'))->assertStatus(200);
        $this->actingAs($kasir)->get(route('kasir.password'))->assertStatus(200);

        $this->actingAs($kasir)->get(route('admin.dashboard'))->assertStatus(403);
        $this->actingAs($kasir)->get(route('admin.finance'))->assertStatus(403);
        $this->actingAs($kasir)->get(route('admin.users'))->assertStatus(403);
        $this->actingAs($kasir)->get(route('admin.password'))->assertStatus(403);

        // Role selain Admin dan Kasir ditolak di seluruh panel
        $this->actingAs($legacyGuru)->get(route('home'))->assertStatus(403);
        $this->actingAs($legacyGuru)->get(route('admin.dashboard'))->assertStatus(403);
        $this->actingAs($legacyGuru)->get(route('kasir.dashboard'))->assertStatus(403);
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
            'agent_fee' => 2500,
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

        // Catat mutasi oleh admin (kas tunai dari transaksi hari ini = Rp 124.500)
        $mutResp = $this->actingAs($admin)->post(route('admin.mutations.store'), [
            'mutation_date' => today()->toDateString(),
            'type' => BalanceMutation::TYPE_DEPOSIT_CASH_TO_BNI,
            'amount' => 100000,
            'notes' => 'Setoran kas loket',
        ]);
        $mutResp->assertRedirect(route('admin.finance'));

        $mutation = BalanceMutation::first();
        $this->assertNotNull($mutation);
        $this->assertEquals(100000.0, (float) $mutation->bni_delta);
        $this->assertEquals(-100000.0, (float) $mutation->cash_delta);

        // Export Excel & PDF
        $excelResp = $this->actingAs($admin)->get(route('admin.finance.export', 'excel'));
        $excelResp->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $excelResp->headers->get('Content-Type'));

        $pdfResp = $this->actingAs($admin)->get(route('admin.finance.export', 'pdf'));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));

        // Admin tetap bebas menambah dan menghapus mutasi meskipun EOD tanggal tersebut sudah diverifikasi Guru,
        // serta memperbarui saldo sistem pada EOD & saran saldo awal hari berikutnya.
        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 500000,
            'opening_cash_balance' => 200000,
            'bni_balance_remaining' => 500000,
            'cash_amount' => 200000,
            'system_bni_balance' => 500000,
            'system_cash_amount' => 200000,
            'system_stamp_count' => 8,
            'is_closed' => true,
            'verified_by' => $admin->id,
        ]);

        $this->actingAs($admin)->delete(route('admin.mutations.destroy', $mutation->id))
            ->assertRedirect(route('admin.finance'));
        $this->assertDatabaseMissing('balance_mutations', ['id' => $mutation->id]);

        $recap->refresh();
        $this->assertTrue($recap->admin_adjusted_after_eod);

        // Tambah mutasi baru oleh admin di tanggal yang sudah terverifikasi
        $this->actingAs($admin)->post(route('admin.mutations.store'), [
            'mutation_date' => today()->toDateString(),
            'type' => BalanceMutation::TYPE_ADD_CASH,
            'amount' => 300000,
            'notes' => 'Tambahan modal laci setelah verifikasi',
        ])->assertRedirect(route('admin.finance'));

        $expectedBalances = DailyRecap::calculateSystemBalancesForDate(today(), $recap->fresh());
        $recap->refresh();
        $this->assertEquals($expectedBalances['system_bni_balance'], (float) $recap->system_bni_balance);
        $this->assertEquals($expectedBalances['system_cash_amount'], (float) $recap->system_cash_amount);

        // Hari berikutnya mengikuti kalkulasi sistem terbaru dari admin
        $nextDaySuggested = DailyRecap::resolveSuggestedOpeningBalancesForDate(today()->addDay());
        $this->assertEquals($expectedBalances['system_bni_balance'], $nextDaySuggested['bni']);
        $this->assertEquals($expectedBalances['system_cash_amount'], $nextDaySuggested['cash']);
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

        $filtered = $this->actingAs($admin)->getJson(route('admin.stamps', ['movement_type' => 'restock']), ['X-Requested-With' => 'XMLHttpRequest']);
        $filtered->assertStatus(200);
        $filtered->assertSee('Restock Awal Audit');
        $filtered->assertDontSee('Penjualan Audit Materai');

        $this->actingAs($admin)->get(route('admin.stamps.export', 'excel'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.stamps.export', 'pdf'))->assertStatus(200);
    }

    public function test_stamp_price_settings_rendered_on_stamps_page_not_eod(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_stamp_settings');

        $this->actingAs($admin)->get(route('admin.stamps'))
            ->assertStatus(200)
            ->assertSee('Pengaturan Harga Materai');

        $this->actingAs($admin)->get(route('admin.eod'))
            ->assertStatus(200)
            ->assertDontSee('Pengaturan Harga Materai');
    }

    public function test_admin_customer_management_edits_spp_prefix_and_blocks_delete_with_transactions(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_cust');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_cust');

        $sppType = TransactionType::firstOrCreate(
            ['code' => 'bayar_spp'],
            ['name' => 'Bayar SPP', 'default_admin_fee' => 2500, 'is_active' => true]
        );
        $transferType = TransactionType::firstOrCreate(
            ['code' => 'transfer_antar_bank'],
            ['name' => 'Transfer Antar Bank', 'default_admin_fee' => 5000, 'is_active' => true]
        );

        $sppCustomer = Customer::create([
            'transaction_type_id' => $sppType->id,
            'customer_identifier' => '98844565001122',
            'customer_name' => 'Rizky Siswa',
            'is_default' => false,
            'last_edited_by' => $cashier->id,
        ]);
        $orphanCustomer = Customer::create([
            'transaction_type_id' => $transferType->id,
            'customer_identifier' => '777888999',
            'customer_name' => 'Nasabah Kosong',
            'is_default' => false,
            'last_edited_by' => $admin->id,
        ]);

        Transaction::create([
            'transaction_number' => 1,
            'transaction_date' => today(),
            'transaction_type_id' => $sppType->id,
            'customer_id' => $sppCustomer->id,
            'amount' => 250000,
            'admin_fee' => 2500,
            'total_payment' => 252500,
            'cashier_id' => $cashier->id,
        ]);

        // Pastikan halaman index kelola nasabah berhasil dimuat beserta relasi transactionType & editor
        $this->actingAs($admin)->get(route('admin.customers'))->assertStatus(200);
        $indexResp = $this->actingAs($admin)->getJson(route('admin.customers'), ['X-Requested-With' => 'XMLHttpRequest']);
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Rizky Siswa');
        $indexResp->assertSee($cashier->full_name);

        // Edit SPP tanpa mengetik prefix 98844565 -> otomatis ditambahkan
        $editResp = $this->actingAs($admin)->put(route('admin.customers.update', $sppCustomer->id), [
            'customer_name' => 'Rizky XII RPL',
            'customer_identifier' => '223344',
            'is_default' => 1,
        ]);
        $editResp->assertRedirect(route('admin.customers'));

        $sppCustomer->refresh();
        $this->assertSame('Rizky XII RPL', $sppCustomer->customer_name);
        $this->assertSame('98844565223344', $sppCustomer->customer_identifier);
        $this->assertTrue($sppCustomer->is_default);

        // Hapus nasabah yang punya transaksi harus diblokir
        $blockedDelete = $this->actingAs($admin)->delete(route('admin.customers.destroy', $sppCustomer->id));
        $blockedDelete->assertRedirect(route('admin.customers'));
        $this->assertDatabaseHas('customers', ['id' => $sppCustomer->id]);

        // Hapus nasabah tanpa transaksi berhasil
        $allowedDelete = $this->actingAs($admin)->delete(route('admin.customers.destroy', $orphanCustomer->id));
        $allowedDelete->assertRedirect(route('admin.customers'));
        $this->assertDatabaseMissing('customers', ['id' => $orphanCustomer->id]);
    }

    public function test_admin_can_update_their_own_password(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_pass');

        $resp = $this->actingAs($admin)->put(route('admin.password.update'), [
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);

        $resp->assertRedirect(route('admin.password'));
        $admin->refresh();
        $this->assertTrue(Hash::check('newpass123', $admin->password));
    }

    public function test_admin_withdraw_bni_to_cash_validates_remaining_bni_balance(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_withdraw_bni');

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 300000,
            'opening_cash_balance' => 50000,
            'bni_balance_remaining' => 300000,
            'opened_by' => $admin->id,
        ]);

        $blocked = $this->actingAs($admin)->post(route('admin.mutations.store'), [
            'mutation_date' => today()->toDateString(),
            'type' => BalanceMutation::TYPE_WITHDRAW_BNI_TO_CASH,
            'amount' => 400000,
            'notes' => 'Melebihi saldo BNI',
        ]);
        $blocked->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('balance_mutations', 0);

        $allowed = $this->actingAs($admin)->post(route('admin.mutations.store'), [
            'mutation_date' => today()->toDateString(),
            'type' => BalanceMutation::TYPE_WITHDRAW_BNI_TO_CASH,
            'amount' => 150000,
            'notes' => 'Tarik ke laci',
        ]);
        $allowed->assertRedirect(route('admin.finance'));

        $this->assertDatabaseHas('balance_mutations', [
            'type' => BalanceMutation::TYPE_WITHDRAW_BNI_TO_CASH,
            'amount' => 150000,
            'bni_delta' => -150000,
            'cash_delta' => 150000,
        ]);

        $balances = DailyRecap::calculateSystemBalancesForDate(today());
        $this->assertEquals(150000.0, $balances['system_bni_balance']);
        $this->assertEquals(200000.0, $balances['system_cash_amount']);
    }

    public function test_admin_mutation_requires_notes_for_single_sided_types(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_notes_rule');

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 500000,
            'opening_cash_balance' => 500000,
            'bni_balance_remaining' => 500000,
            'opened_by' => $admin->id,
        ]);

        $blocked = $this->actingAs($admin)->post(route('admin.mutations.store'), [
            'mutation_date' => today()->toDateString(),
            'type' => BalanceMutation::TYPE_TOPUP_BNI,
            'amount' => 100000,
            'notes' => '',
        ]);
        $blocked->assertSessionHasErrors('notes');

        $allowed = $this->actingAs($admin)->post(route('admin.mutations.store'), [
            'mutation_date' => today()->toDateString(),
            'type' => BalanceMutation::TYPE_TOPUP_BNI,
            'amount' => 100000,
            'notes' => 'Top-up dari bendahara',
        ]);
        $allowed->assertRedirect(route('admin.finance'));
        $this->assertDatabaseCount('balance_mutations', 1);
    }

    public function test_admin_finance_paginates_mutations_at_five_per_page(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_mutations_pagination');
        $today = today()->toDateString();

        for ($i = 1; $i <= 7; $i++) {
            BalanceMutation::create([
                'mutation_date' => $today,
                'type' => BalanceMutation::TYPE_TOPUP_BNI,
                'amount' => 10000 * $i,
                'bni_delta' => 10000 * $i,
                'cash_delta' => 0,
                'notes' => "Mutasi {$i}",
                'user_id' => $admin->id,
            ]);
        }

        $pageOne = $this->actingAs($admin)->get(route('admin.finance', [
            'start_date' => $today,
            'end_date' => $today,
        ]));

        $pageOne->assertStatus(200)
            ->assertViewHas('mutations', fn ($mutations) => $mutations->count() === 5
                && $mutations->total() === 7
                && $mutations->lastPage() === 2)
            ->assertSee('Riwayat Mutasi Modal (7 Catatan)');

        $ajaxPageOne = $this->actingAs($admin)->getJson(route('admin.finance', [
            'table' => 'mutations',
            'start_date' => $today,
            'end_date' => $today,
            'start' => 0,
            'length' => 5,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);

        $ajaxPageOne->assertStatus(200)
            ->assertJsonPath('recordsTotal', 7)
            ->assertJsonCount(5, 'data');

        $ajaxPageTwo = $this->actingAs($admin)->getJson(route('admin.finance', [
            'table' => 'mutations',
            'start_date' => $today,
            'end_date' => $today,
            'start' => 5,
            'length' => 5,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);

        $ajaxPageTwo->assertStatus(200)
            ->assertJsonPath('recordsTotal', 7)
            ->assertJsonCount(2, 'data');
    }
}

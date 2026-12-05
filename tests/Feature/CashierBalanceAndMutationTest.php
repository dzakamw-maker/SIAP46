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
use Tests\TestCase;

class CashierBalanceAndMutationTest extends TestCase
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

    public function test_cashier_dashboard_displays_live_balances_and_low_balance_badges(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_live');

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 400000,
            'opening_cash_balance' => 150000,
            'bni_balance_remaining' => 400000,
            'opened_by' => $cashier->id,
        ]);

        $response = $this->actingAs($cashier)->get(route('kasir.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Rp 400.000');
        $response->assertSee('Rp 150.000');
        $response->assertSee('Saldo Menipis');
    }

    public function test_transaction_is_blocked_when_bni_balance_would_become_negative(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_guard');
        $transferType = TransactionType::firstOrCreate(
            ['code' => 'transfer_antar_bank'],
            ['name' => 'Transfer Antar Bank', 'default_admin_fee' => 5000, 'is_active' => true]
        );

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 500000,
            'opening_cash_balance' => 100000,
            'bni_balance_remaining' => 500000,
            'opened_by' => $cashier->id,
        ]);

        $response = $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $transferType->id,
            'customer_name' => 'Budi Santoso',
            'customer_identifier' => '1234567890',
            'amount' => 600000,
            'admin_fee' => 5000,
            'cash_received' => 605000,
            'is_default' => '0',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_tarik_tunai_and_materai_succeed_even_when_opening_bni_and_cash_are_zero(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_tarik');
        $tarikType = TransactionType::firstOrCreate(
            ['code' => 'tarik_tunai_bni'],
            ['name' => 'Tarik Tunai Agen46', 'default_admin_fee' => 3000, 'is_active' => true]
        );
        $materaiType = TransactionType::firstOrCreate(
            ['code' => 'pembelian_materai'],
            ['name' => 'Pembelian Materai 10000', 'default_admin_fee' => 0, 'is_active' => true]
        );

        Setting::setValue(Setting::STAMP_SELLING_PRICE, '11000');
        StampDutyRecord::create([
            'record_date' => today(),
            'quantity_purchased' => 10,
            'quantity_sold' => 0,
            'remaining_stock' => 10,
            'amount' => 100000,
            'cashier_id' => $cashier->id,
        ]);

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 0,
            'opening_cash_balance' => 0,
            'bni_balance_remaining' => 0,
            'opened_by' => $cashier->id,
        ]);

        $tarikResp = $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $tarikType->id,
            'customer_name' => 'Siti Aminah',
            'customer_identifier' => '99887766',
            'amount' => 250000,
            'admin_fee' => 3000,
            'cash_received' => 3000,
            'is_default' => '0',
        ]);
        $tarikResp->assertRedirect(route('kasir.dashboard'));

        $tarikTx = Transaction::first();
        $this->assertNotNull($tarikTx);
        $this->assertEquals(250000.0, (float) $tarikTx->bni_balance_after);

        // Sekarang saldo BNI 250.000; jual materai tetap bebas tanpa cek pengurangan BNI
        $materaiResp = $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $materaiType->id,
            'customer_name' => 'Andi Materai',
            'stamp_quantity' => 2,
            'stamp_price' => 11000,
            'cash_received' => 22000,
        ]);
        $materaiResp->assertRedirect(route('kasir.dashboard'));
        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_cashier_can_record_mid_day_topup_which_unblocks_subsequent_transaction(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_topup');
        $setorType = TransactionType::firstOrCreate(
            ['code' => 'setor_tunai_bni'],
            ['name' => 'Setor Tunai BNI', 'default_admin_fee' => 3000, 'is_active' => true]
        );

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 200000,
            'opening_cash_balance' => 50000,
            'bni_balance_remaining' => 200000,
            'opened_by' => $cashier->id,
        ]);

        $mutResp = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
            'type' => BalanceMutation::TYPE_TOPUP_BNI,
            'amount' => 500000,
            'notes' => 'Top-up dari bendahara siang',
        ]);

        $mutResp->assertRedirect(route('kasir.dashboard'));
        $this->assertDatabaseHas('balance_mutations', [
            'type' => BalanceMutation::TYPE_TOPUP_BNI,
            'amount' => 500000,
            'bni_delta' => 500000,
            'cash_delta' => 0,
        ]);

        // Kini saldo BNI = 700.000, transaksi 600.000 harus berhasil
        $txResp = $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $setorType->id,
            'customer_name' => 'Rani Kusuma',
            'customer_identifier' => '5544332211',
            'amount' => 600000,
            'admin_fee' => 3000,
            'cash_received' => 603000,
            'is_default' => '0',
        ]);

        $txResp->assertRedirect(route('kasir.dashboard'));
        $tx = Transaction::latest('id')->first();
        $this->assertEquals(100000.0, (float) $tx->bni_balance_after);
    }

    public function test_cashier_cannot_record_mutation_before_opening_or_after_eod_verification(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_locked');
        $admin = $this->createUserWithRole('Admin', 'admin_verify');

        // 1. Belum buka loket
        $beforeOpen = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
            'type' => BalanceMutation::TYPE_ADD_CASH,
            'amount' => 100000,
        ]);
        $beforeOpen->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('balance_mutations', 0);

        // 2. Loket dibuka lalu EOD diverifikasi Admin
        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 1000000,
            'opening_cash_balance' => 100000,
            'bni_balance_remaining' => 1000000,
            'cash_amount' => 100000,
            'is_closed' => true,
            'verified_by' => $admin->id,
        ]);

        $afterVerify = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
            'type' => BalanceMutation::TYPE_ADD_CASH,
            'amount' => 100000,
        ]);
        $afterVerify->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('balance_mutations', 0);
    }

    public function test_admin_destroy_transaction_recalculates_bni_trail_with_chronological_mutations(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_trail');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_trail');
        $setorType = TransactionType::firstOrCreate(
            ['code' => 'setor_tunai_bni'],
            ['name' => 'Setor Tunai BNI', 'default_admin_fee' => 2500, 'is_active' => true]
        );
        $customer = Customer::create([
            'transaction_type_id' => $setorType->id,
            'customer_identifier' => '888000111',
            'customer_name' => 'Pelanggan Uji',
            'is_default' => true,
        ]);

        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 1000000,
            'opening_cash_balance' => 0,
            'bni_balance_remaining' => 1000000,
            'opened_by' => $cashier->id,
        ]);

        $this->travelTo(now()->setTime(9, 0));
        $tx1 = Transaction::create([
            'transaction_number' => 1,
            'transaction_date' => today(),
            'transaction_type_id' => $setorType->id,
            'customer_id' => $customer->id,
            'amount' => 200000,
            'admin_fee' => 2500,
            'total_payment' => 202500,
            'bni_balance_after' => 800000,
            'cashier_id' => $cashier->id,
        ]);

        $this->travelTo(now()->setTime(10, 0));
        BalanceMutation::create([
            'mutation_date' => today(),
            'type' => BalanceMutation::TYPE_TOPUP_BNI,
            'amount' => 500000,
            'bni_delta' => 500000,
            'cash_delta' => 0,
            'user_id' => $cashier->id,
        ]);

        $this->travelTo(now()->setTime(11, 0));
        $tx2 = Transaction::create([
            'transaction_number' => 2,
            'transaction_date' => today(),
            'transaction_type_id' => $setorType->id,
            'customer_id' => $customer->id,
            'amount' => 300000,
            'admin_fee' => 2500,
            'total_payment' => 302500,
            'bni_balance_after' => 1000000,
            'cashier_id' => $cashier->id,
        ]);

        $resp = $this->actingAs($admin)->delete(route('admin.transactions.destroy', $tx1->id));
        $resp->assertRedirect(route('admin.transactions'));

        $tx2->refresh();
        $recap->refresh();
        $this->assertEquals(1200000.0, (float) $tx2->bni_balance_after);
        $this->assertEquals(1200000.0, (float) $recap->bni_balance_remaining);
    }

    public function test_withdraw_bni_to_cash_updates_balances_and_blocks_excess_withdrawal(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_withdraw_bni');

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 500000,
            'opening_cash_balance' => 100000,
            'bni_balance_remaining' => 500000,
            'opened_by' => $cashier->id,
        ]);

        // Diblokir jika nominal melebihi sisa saldo BNI saat ini (500.000)
        $blocked = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
            'type' => BalanceMutation::TYPE_WITHDRAW_BNI_TO_CASH,
            'amount' => 600000,
            'notes' => 'Tarik berlebih',
        ]);
        $blocked->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('balance_mutations', 0);

        // Berhasil jika nominal <= sisa saldo BNI
        $allowed = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
            'type' => BalanceMutation::TYPE_WITHDRAW_BNI_TO_CASH,
            'amount' => 200000,
            'notes' => 'Tarik ke kas laci',
        ]);
        $allowed->assertRedirect(route('kasir.dashboard'));

        $this->assertDatabaseHas('balance_mutations', [
            'type' => BalanceMutation::TYPE_WITHDRAW_BNI_TO_CASH,
            'amount' => 200000,
            'bni_delta' => -200000,
            'cash_delta' => 200000,
        ]);

        $balances = DailyRecap::calculateSystemBalancesForDate(today());
        $this->assertEquals(300000.0, $balances['system_bni_balance']);
        $this->assertEquals(300000.0, $balances['system_cash_amount']);
    }

    public function test_cash_reducing_mutations_block_when_exceeding_cash_drawer_balance(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_cash_guard');

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 500000,
            'opening_cash_balance' => 100000,
            'bni_balance_remaining' => 500000,
            'opened_by' => $cashier->id,
        ]);

        foreach ([BalanceMutation::TYPE_DEPOSIT_CASH_TO_BNI, BalanceMutation::TYPE_WITHDRAW_CASH] as $type) {
            $blocked = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
                'type' => $type,
                'amount' => 150000,
                'notes' => 'Uji batas kas',
            ]);
            $blocked->assertSessionHasErrors('amount');
        }

        $this->assertDatabaseCount('balance_mutations', 0);

        $allowed = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
            'type' => BalanceMutation::TYPE_WITHDRAW_CASH,
            'amount' => 50000,
            'notes' => 'Setor ke bendahara',
        ]);
        $allowed->assertRedirect(route('kasir.dashboard'));

        $balances = DailyRecap::calculateSystemBalancesForDate(today());
        $this->assertEquals(50000.0, $balances['system_cash_amount']);
    }

    public function test_cashier_mutation_after_eod_submission_marks_needs_eod_update(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_eod_mut');

        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 500000,
            'opening_cash_balance' => 100000,
            'bni_balance_remaining' => 500000,
            'is_closed' => true,
            'needs_eod_update' => false,
            'opened_by' => $cashier->id,
        ]);

        $resp = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
            'type' => BalanceMutation::TYPE_TOPUP_BNI,
            'amount' => 100000,
            'notes' => 'Top-up setelah kirim EOD',
        ]);
        $resp->assertRedirect(route('kasir.dashboard'));

        $recap->refresh();
        $this->assertTrue($recap->needs_eod_update);
    }

    public function test_notes_are_required_only_for_single_sided_mutations(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_notes_rule');

        DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 500000,
            'opening_cash_balance' => 500000,
            'bni_balance_remaining' => 500000,
            'opened_by' => $cashier->id,
        ]);

        foreach ([BalanceMutation::TYPE_TOPUP_BNI, BalanceMutation::TYPE_ADD_CASH, BalanceMutation::TYPE_WITHDRAW_CASH] as $singleType) {
            $missing = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
                'type' => $singleType,
                'amount' => 50000,
                'notes' => '',
            ]);
            $missing->assertSessionHasErrors('notes');
        }

        // Mutasi dua saldo (transfer internal) tetap boleh tanpa catatan
        foreach ([BalanceMutation::TYPE_DEPOSIT_CASH_TO_BNI, BalanceMutation::TYPE_WITHDRAW_BNI_TO_CASH] as $twoSidedType) {
            $ok = $this->actingAs($cashier)->post(route('kasir.mutations.store'), [
                'type' => $twoSidedType,
                'amount' => 50000,
                'notes' => '',
            ]);
            $ok->assertRedirect(route('kasir.dashboard'));
        }

        $this->assertDatabaseCount('balance_mutations', 2);
    }
}

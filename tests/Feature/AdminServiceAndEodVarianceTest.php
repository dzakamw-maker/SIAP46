<?php

namespace Tests\Feature;

use App\Models\DailyRecap;
use App\Models\Role;
use App\Models\StaffAttendance;
use App\Models\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AdminServiceAndEodVarianceTest extends TestCase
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

    public function test_standard_services_use_expected_default_admin_fee_and_agent_fee(): void
    {
        $this->assertDatabaseHas('transaction_types', [
            'code' => 'setor_tunai_bni',
            'default_admin_fee' => 3000,
            'default_agent_fee' => 1500,
        ]);

        $this->assertDatabaseHas('transaction_types', [
            'code' => 'setor_tunai_antar_bank',
            'default_admin_fee' => 9000,
            'default_agent_fee' => 4500,
        ]);

        $this->assertDatabaseHas('transaction_types', [
            'code' => 'pulsa_indosat',
            'default_admin_fee' => 3000,
            'default_agent_fee' => 1500,
        ]);

        $this->assertDatabaseHas('transaction_types', [
            'code' => 'materai',
            'default_admin_fee' => 0,
            'default_agent_fee' => 0,
        ]);

        $this->assertDatabaseHas('transaction_types', [
            'code' => 'bayar_spp',
            'default_admin_fee' => 3000,
            'default_agent_fee' => 1500,
        ]);
    }

    public function test_cashier_cannot_access_admin_services_endpoints(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_srv_403', 'Kasir Siswa');
        $type = TransactionType::where('code', 'setor_tunai_bni')->firstOrFail();

        $this->actingAs($cashier)->get(route('admin.services'))->assertForbidden();
        $this->actingAs($cashier)->post(route('admin.services.store'), [
            'name' => 'Layanan Baru',
            'default_admin_fee' => 2500,
            'default_agent_fee' => 1500,
            'is_active' => true,
        ])->assertForbidden();
        $this->actingAs($cashier)->put(route('admin.services.update', $type->id), [
            'name' => 'Setor Tunai BNI',
            'default_admin_fee' => 9999,
            'default_agent_fee' => 5000,
            'is_active' => true,
        ])->assertForbidden();
        $this->actingAs($cashier)->delete(route('admin.services.destroy', $type->id))->assertForbidden();
    }

    public function test_admin_can_create_and_update_services_and_sync_to_home_and_cashier(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_srv', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_srv', 'Kasir Siswa');

        // Admin menambah layanan baru
        $this->actingAs($admin)->post(route('admin.services.store'), [
            'name' => 'TOPUP- OVO',
            'default_admin_fee' => 3500,
            'default_agent_fee' => 2000,
            'description' => 'Top up saldo OVO pakai nomor HP.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.services'));

        $this->assertDatabaseHas('transaction_types', [
            'code' => 'topup_ovo',
            'name' => 'TOPUP- OVO',
            'default_admin_fee' => 3500,
            'default_agent_fee' => 2000,
            'is_active' => true,
        ]);

        // Admin mengubah tarif Setor Tunai BNI menjadi Rp 4.000 dengan Fee Rp 2.500
        $setor = TransactionType::where('code', 'setor_tunai_bni')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.services.update', $setor->id), [
            'name' => 'Setor Tunai BNI',
            'default_admin_fee' => 4000,
            'default_agent_fee' => 2500,
            'description' => 'Setoran rekening BNI terbaru.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.services'));

        // Admin menonaktifkan PDAM
        $pdam = TransactionType::where('code', 'pdam')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.services.update', $pdam->id), [
            'name' => 'PDAM',
            'default_admin_fee' => 2500,
            'default_agent_fee' => 2500,
            'is_active' => '0',
        ])->assertRedirect(route('admin.services'));

        // Cek Landing Page publik sebagai guest tersinkron
        auth()->logout();
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('TOPUP- OVO');
        $homeResponse->assertSee('Rp 4.000');
        $homeResponse->assertDontSee('>PDAM<', false);

        // Cek Kasir POS tersinkron dan input admin_fee readonly
        $posResponse = $this->actingAs($cashier)->get(route('kasir.dashboard'));
        $posResponse->assertOk();
        $posResponse->assertSee('TOPUP- OVO');
        $posResponse->assertSee('data-fee="4000"', false);
        $posResponse->assertSee('readonly', false);
        $posResponse->assertDontSee('>PDAM<', false);

        // Transaksi pada layanan nonaktif ditolak
        $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $pdam->id,
            'customer_identifier' => '123456',
            'customer_name' => 'Pelanggan PDAM',
            'amount' => 50000,
        ])->assertSessionHasErrors(['transaction_type_id']);
    }

    public function test_admin_eod_page_and_exports_show_system_vs_actual_discrepancy(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_var', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_var', 'Kasir Siswa');

        DailyRecap::create([
            'recap_date' => '2026-11-28',
            'opening_bni_balance' => 10000000,
            'opening_cash_balance' => 500000,
            'bni_balance_remaining' => 10000000,
            'cash_amount' => 495000,
            'stamp_remaining_value' => 20,
            'system_bni_balance' => 10000000,
            'system_cash_amount' => 500000,
            'system_stamp_count' => 20,
            'total' => 10695000,
            'opened_by' => $cashier->id,
            'recorded_by' => $cashier->id,
            'verified_by' => null,
            'is_closed' => true,
            'notes' => 'Selisih kurang kas 5rb',
        ]);

        $page = $this->actingAs($admin)->getJson(route('admin.eod'), ['X-Requested-With' => 'XMLHttpRequest']);
        $page->assertOk();
        $page->assertSee('Kas: -Rp 5.000');

        $excel = $this->actingAs($admin)->get(route('admin.eod.export', ['format' => 'excel']));
        $excel->assertOk();
        $tempFile = tempnam(sys_get_temp_dir(), 'siap46_var_');
        $this->assertNotFalse($tempFile);
        try {
            file_put_contents($tempFile, $excel->streamedContent());
            $rows = IOFactory::load($tempFile)->getActiveSheet()->toArray(null, false, false, false);
            $joined = implode("\n", array_map(static fn (array $r): string => implode(' | ', $r), $rows));
            $this->assertStringContainsString('Selisih Kas', $joined);
            $this->assertStringContainsString('-5000', $joined);
        } finally {
            if (is_string($tempFile) && file_exists($tempFile)) {
                unlink($tempFile);
            }
        }

        $pdf = $this->actingAs($admin)->get(route('admin.eod.export', ['format' => 'pdf']));
        $pdf->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_admin_cannot_verify_open_eod_before_cashier_closes_shift(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_open_eod', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_open_eod', 'Kasir Siswa');

        $openRecap = DailyRecap::create([
            'recap_date' => '2026-12-04',
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 250000,
            'opened_by' => $cashier->id,
            'is_closed' => false,
            'verified_by' => null,
        ]);

        // Halaman admin.eod menampilkan status Loket Aktif (Belum EOD), Estimasi Sistem, dan tanpa tombol Verifikasi
        $page = $this->actingAs($admin)->getJson(route('admin.eod'), ['X-Requested-With' => 'XMLHttpRequest']);
        $page->assertOk();
        $page->assertSee('Loket Aktif (Belum EOD)');
        $page->assertSee('Estimasi Sistem');
        $page->assertSee('Belum Tutup Shift');
        $page->assertDontSee('openVerifyModal('.$openRecap->id.',', false);

        // Filter Menunggu Verifikasi (pending) tidak menampilkan loket yang belum tutup shift
        $pendingPage = $this->actingAs($admin)->getJson(route('admin.eod', ['verification_status' => 'pending']), ['X-Requested-With' => 'XMLHttpRequest']);
        $pendingPage->assertOk();
        $pendingPage->assertDontSee('Loket Aktif (Belum EOD)', false);

        // Backend menolak POST verify jika is_closed masih false
        $this->actingAs($admin)
            ->post(route('admin.eod.verify', $openRecap->id))
            ->assertSessionHasErrors(['eod']);

        $this->assertNull($openRecap->fresh()->verified_by);

        // Setelah kasir mengirim EOD (is_closed = true), admin dapat memverifikasi
        $openRecap->update([
            'bni_balance_remaining' => 5000000,
            'cash_amount' => 250000,
            'stamp_remaining_value' => 10,
            'recorded_by' => $cashier->id,
            'is_closed' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.eod.verify', $openRecap->id))
            ->assertSessionHasNoErrors();

        $this->assertSame($admin->id, $openRecap->fresh()->verified_by);
    }

    public function test_admin_cannot_set_agent_fee_higher_than_admin_fee(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_fee_val', 'Guru Pembimbing');

        $this->actingAs($admin)->post(route('admin.services.store'), [
            'name' => 'Layanan Invalid Fee',
            'default_admin_fee' => 3000,
            'default_agent_fee' => 4000,
            'is_active' => '1',
        ])->assertSessionHasErrors(['default_agent_fee']);

        $this->assertDatabaseMissing('transaction_types', [
            'name' => 'Layanan Invalid Fee',
        ]);
    }

    public function test_admin_can_delete_unused_service_and_cannot_delete_used_service(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_del_srv', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_del_srv', 'Kasir Siswa');

        // Layanan baru yang belum dipakai bisa dihapus
        $unused = TransactionType::create([
            'code' => 'layanan_tes_hapus',
            'name' => 'Layanan Tes Hapus',
            'default_admin_fee' => 3000,
            'default_agent_fee' => 1500,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.services.destroy', $unused->id))
            ->assertRedirect(route('admin.services'));

        $this->assertDatabaseMissing('transaction_types', ['id' => $unused->id]);

        // Layanan yang sudah punya transaksi tidak boleh dihapus
        $used = TransactionType::where('code', 'setor_tunai_bni')->firstOrFail();
        $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $used->id,
            'customer_identifier' => '0123456789',
            'customer_name' => 'Nasabah Setor',
            'amount' => 100000,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->delete(route('admin.services.destroy', $used->id))
            ->assertSessionHasErrors(['service']);

        $this->assertDatabaseHas('transaction_types', ['id' => $used->id]);
    }

    public function test_cashier_transaction_records_agent_fee_and_dashboard_uses_agent_fee_for_net_profit(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_profit', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_profit', 'Kasir Siswa');

        $service = TransactionType::where('code', 'tarik_tunai')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.services.update', $service->id), [
            'name' => $service->name,
            'default_admin_fee' => 5000,
            'default_agent_fee' => 2000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.services'));

        $this->actingAs($cashier)->post(route('kasir.transactions.store'), [
            'transaction_type_id' => $service->id,
            'customer_identifier' => '987654321',
            'customer_name' => 'Nasabah Tarik',
            'amount' => 200000,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transactions', [
            'transaction_type_id' => $service->id,
            'admin_fee' => 5000,
            'agent_fee' => 2000,
            'total_payment' => 205000,
        ]);

        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertViewHas('todayAdminFee', 5000.0);
        $dashboard->assertViewHas('todayAgentFee', 2000.0);
        $dashboard->assertViewHas('todayNetProfit', 2000.0);
    }

    public function test_admin_can_fetch_eod_detail_json_and_cashier_is_forbidden(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_eod_detail', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_eod_detail', 'Kasir Detail');

        StaffAttendance::create([
            'user_id' => $cashier->id,
            'attendance_date' => today(),
            'checked_in_at' => now(),
        ]);

        $recap = DailyRecap::create([
            'recap_date' => today(),
            'opening_bni_balance' => 5000000,
            'opening_cash_balance' => 1000000,
            'bni_balance_remaining' => 5000000,
            'cash_amount' => 1000000,
            'stamp_remaining_value' => 5,
            'system_bni_balance' => 5000000,
            'system_cash_amount' => 1000000,
            'system_stamp_count' => 5,
            'total' => 6050000,
            'opened_by' => $cashier->id,
            'recorded_by' => $cashier->id,
            'is_closed' => true,
        ]);

        $this->actingAs($cashier)
            ->getJson(route('admin.eod.detail', $recap))
            ->assertStatus(403);

        $response = $this->actingAs($admin)
            ->getJson(route('admin.eod.detail', $recap))
            ->assertOk();

        $response->assertJsonPath('recap.id', $recap->id);
        $response->assertJsonPath('recap.opening_bni_balance', 5000000);
        $response->assertJsonPath('audit.system_bni_balance', 5000000);
        $response->assertJsonPath('on_duty_cashiers.0.full_name', 'Kasir Detail');
        $response->assertJsonStructure([
            'recap',
            'audit',
            'summary' => ['transaction_count', 'total_amount', 'total_admin_fee', 'total_payment', 'mutation_count', 'stamp_record_count'],
            'transactions',
            'mutations',
            'stamps',
            'on_duty_cashiers',
        ]);
    }
}

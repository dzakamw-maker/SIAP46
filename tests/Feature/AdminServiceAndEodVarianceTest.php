<?php

namespace Tests\Feature;

use App\Models\DailyRecap;
use App\Models\Role;
use App\Models\TransactionType;
use App\Models\User;
use App\Services\SimpleSpreadsheetReader;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_cashier_cannot_access_admin_services_endpoints(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_srv_403', 'Kasir Siswa');
        $type = TransactionType::where('code', 'setor_tunai_bni')->firstOrFail();

        $this->actingAs($cashier)->get(route('admin.services'))->assertForbidden();
        $this->actingAs($cashier)->post(route('admin.services.store'), [
            'name' => 'Layanan Baru',
            'default_admin_fee' => 2500,
            'is_active' => true,
        ])->assertForbidden();
        $this->actingAs($cashier)->put(route('admin.services.update', $type->id), [
            'name' => 'Setor Tunai BNI',
            'default_admin_fee' => 9999,
            'is_active' => true,
        ])->assertForbidden();
    }

    public function test_admin_can_create_and_update_services_and_sync_to_home_and_cashier(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_srv', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_srv', 'Kasir Siswa');

        // Admin menambah layanan baru
        $this->actingAs($admin)->post(route('admin.services.store'), [
            'name' => 'TOPUP- OVO',
            'default_admin_fee' => 3500,
            'description' => 'Top up saldo OVO pakai nomor HP.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.services'));

        $this->assertDatabaseHas('transaction_types', [
            'code' => 'topup_ovo',
            'name' => 'TOPUP- OVO',
            'default_admin_fee' => 3500,
            'is_active' => true,
        ]);

        // Admin mengubah tarif Setor Tunai BNI menjadi Rp 4.000
        $setor = TransactionType::where('code', 'setor_tunai_bni')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.services.update', $setor->id), [
            'name' => 'Setor Tunai BNI',
            'default_admin_fee' => 4000,
            'description' => 'Setoran rekening BNI terbaru.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.services'));

        // Admin menonaktifkan PDAM
        $pdam = TransactionType::where('code', 'pdam')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.services.update', $pdam->id), [
            'name' => 'PDAM',
            'default_admin_fee' => 2500,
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

        $page = $this->actingAs($admin)->get(route('admin.eod'));
        $page->assertOk();
        $page->assertSee('Kas: -Rp 5.000');

        $excel = $this->actingAs($admin)->get(route('admin.eod.export', ['format' => 'excel']));
        $excel->assertOk();
        $tempFile = tempnam(sys_get_temp_dir(), 'siap46_var_');
        $this->assertNotFalse($tempFile);
        try {
            file_put_contents($tempFile, $excel->streamedContent());
            $rows = SimpleSpreadsheetReader::readXlsx($tempFile);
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
        $page = $this->actingAs($admin)->get(route('admin.eod'));
        $page->assertOk();
        $page->assertSee('Loket Aktif (Belum EOD)');
        $page->assertSee('Estimasi Sistem');
        $page->assertSee('Belum Tutup Shift');
        $page->assertDontSee('openVerifyModal('.$openRecap->id.',', false);

        // Filter Menunggu Verifikasi (pending) tidak menampilkan loket yang belum tutup shift
        $pendingPage = $this->actingAs($admin)->get(route('admin.eod', ['verification_status' => 'pending']));
        $pendingPage->assertOk();
        $pendingPage->assertDontSee('Loket Aktif (Belum EOD)');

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
}

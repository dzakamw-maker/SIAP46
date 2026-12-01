<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\TransactionType;
use App\Models\User;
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
}

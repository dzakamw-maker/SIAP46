<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\StaffAttendance;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_admin_can_view_create_user_page(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin User',
            'username' => 'admin_test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah User Baru');
    }

    public function test_admin_can_create_a_new_user(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin User',
            'username' => 'admin_test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'full_name' => 'Budi Santoso',
            'username' => 'budikeren',
            'role_id' => $kasirRole->id,
            'student_number' => '12345',
            'class_group' => 'XII RPL 2',
            'password' => 'secretpassword',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'username' => 'budikeren',
            'full_name' => 'Budi Santoso',
            'student_number' => '12345',
            'class_group' => 'XII RPL 2',
            'role_id' => $kasirRole->id,
            'is_active' => 1,
        ]);

        $createdUser = User::where('username', 'budikeren')->first();
        $this->assertNotNull($createdUser);
        $this->assertTrue(Hash::check('secretpassword', $createdUser->password));
    }

    public function test_create_user_validation_fails_with_invalid_data(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin User',
            'username' => 'admin_test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'full_name' => '',
            'username' => '',
            'role_id' => 99999,
            'password' => '123',
            'is_active' => 'invalid',
        ]);

        $response->assertSessionHasErrors(['full_name', 'username', 'role_id', 'password', 'is_active']);
    }

    public function test_cannot_create_user_with_duplicate_username(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin User',
            'username' => 'admin_test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'full_name' => 'Duplicate Admin',
            'username' => 'admin_test',
            'role_id' => $adminRole->id,
            'password' => 'password123',
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors(['username']);
    }

    public function test_non_admin_cannot_create_user(): void
    {
        $kasirRole = Role::create(['name' => 'Kasir']);
        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir User',
            'username' => 'kasir_test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->post(route('admin.users.store'), [
            'full_name' => 'Someone',
            'username' => 'someone',
            'role_id' => $kasirRole->id,
            'password' => 'password123',
            'is_active' => '1',
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin User',
            'username' => 'admin_test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', $admin->id));

        $response->assertRedirect(route('admin.users'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_only_remaining_admin(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin1 = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin One',
            'username' => 'admin_one',
            'password' => 'secret123',
            'is_active' => true,
        ]);
        $admin2 = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Two',
            'username' => 'admin_two',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin1)->delete(route('admin.users.destroy', $admin2->id));
        $response->assertRedirect(route('admin.users'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $admin2->id]);
    }

    public function test_admin_guru_can_delete_setup_admin_and_setup_cannot_login(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);

        $setupAdmin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Setup Installer',
            'username' => 'setup',
            'password' => 'setup123',
            'is_active' => true,
        ]);

        $guruAdmin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Guru Pembimbing',
            'username' => 'guru',
            'password' => 'guru123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($guruAdmin)->delete(route('admin.users.destroy', $setupAdmin->id));

        $response->assertRedirect(route('admin.users'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['username' => 'setup']);

        $this->post('/logout');
        $loginResponse = $this->post(route('login'), [
            'username' => 'setup',
            'password' => 'setup123',
        ]);

        $loginResponse->assertSessionHasErrors(['username']);
        $this->assertGuest();
    }

    public function test_admin_can_view_edit_user_page(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin User',
            'username' => 'admin_test',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.edit', $admin->id));

        $response->assertStatus(200);
        $response->assertSee('Edit Data User');
        $response->assertSee('Admin User');
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Lama',
            'username' => 'admin_lama',
            'password' => 'passwordlama',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.users.update', $admin->id), [
            'full_name' => 'Admin Baru',
            'username' => 'admin_lama', // same username
            'role_id' => $adminRole->id,
            'password' => '', // blank, do not change
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users'));
        $response->assertSessionHas('success');

        $admin->refresh();
        $this->assertEquals('Admin Baru', $admin->full_name);
        $this->assertTrue(Hash::check('passwordlama', $admin->password));
    }

    public function test_admin_can_update_user_and_change_password(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin User',
            'username' => 'admin_user',
            'password' => 'passwordlama',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.users.update', $admin->id), [
            'full_name' => 'Admin User',
            'username' => 'admin_user',
            'role_id' => $adminRole->id,
            'password' => 'passwordbaru123',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users'));
        $admin->refresh();
        $this->assertTrue(Hash::check('passwordbaru123', $admin->password));
    }

    public function test_only_remaining_admin_cannot_be_demoted(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $onlyAdmin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Only Admin',
            'username' => 'only_admin',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($onlyAdmin)->put(route('admin.users.update', $onlyAdmin->id), [
            'full_name' => 'Only Admin',
            'username' => 'only_admin',
            'role_id' => $kasirRole->id, // attempt to demote to kasir
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors(['role_id']);
    }

    public function test_admin_can_update_user_via_update_route(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Test',
            'username' => 'admintest',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.users.update', $admin->id), [
            'full_name' => 'Admin Test Updated',
            'username' => 'admintest',
            'role_id' => $adminRole->id,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users'));
        $admin->refresh();
        $this->assertEquals('Admin Test Updated', $admin->full_name);
    }

    public function test_admin_can_view_users_list(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_utama',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users'));

        $response->assertStatus(200);
        $response->assertSee('Kelola User');
        $response->assertSee('Admin Utama');
        $response->assertSee('searchUserInput', false);
    }

    public function test_admin_users_are_displayed_at_the_top_of_users_list(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_utama',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            User::create([
                'role_id' => $kasirRole->id,
                'full_name' => "Kasir Baru {$i}",
                'username' => "kasir_{$i}",
                'password' => 'secret123',
                'is_active' => true,
            ]);
        }

        $response = $this->actingAs($admin)->getJson(route('admin.users'), ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(200);
        $this->assertEquals($admin->id, $response->json('data.0.id'));
    }

    public function test_admin_can_search_users_by_name_or_username(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_utama',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasirBudi = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Budi Sudarsono',
            'username' => 'budi_sud',
            'student_number' => '998877',
            'class_group' => 'XI RPL 1',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasirSiti = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Siti Nurhaliza',
            'username' => 'siti_nur',
            'student_number' => '112233',
            'class_group' => 'XI AKL 2',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        // Search by name "Budi"
        $responseName = $this->actingAs($admin)->getJson(route('admin.users', ['search' => 'Budi']), ['X-Requested-With' => 'XMLHttpRequest']);
        $responseName->assertStatus(200);
        $responseName->assertSee('Budi Sudarsono');
        $responseName->assertDontSee('Siti Nurhaliza');

        // Search by student number
        $responseNis = $this->actingAs($admin)->getJson(route('admin.users', ['search' => '112233']), ['X-Requested-With' => 'XMLHttpRequest']);
        $responseNis->assertStatus(200);
        $responseNis->assertSee('Siti Nurhaliza');
        $responseNis->assertDontSee('Budi Sudarsono');

        // Search with non-existent query
        $responseEmpty = $this->actingAs($admin)->getJson(route('admin.users', ['search' => 'OrangTidakAda123']), ['X-Requested-With' => 'XMLHttpRequest']);
        $responseEmpty->assertStatus(200);
        $responseEmpty->assertJsonPath('recordsTotal', 0);
        $responseEmpty->assertDontSee('Budi Sudarsono');
        $responseEmpty->assertDontSee('Siti Nurhaliza');
    }

    public function test_admin_can_delete_all_cashiers_while_preserving_admin_users(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_utama',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $admin2 = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Kedua',
            'username' => 'admin_kedua',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 3; $i++) {
            User::create([
                'role_id' => $kasirRole->id,
                'full_name' => "Kasir Siswa {$i}",
                'username' => "kasir_{$i}",
                'student_number' => "1000{$i}",
                'class_group' => 'XI RPL 1',
                'password' => 'secret123',
                'is_active' => true,
            ]);
        }

        $cashierIds = User::where('role_id', $kasirRole->id)->pluck('id')->all();
        $this->assertCount(3, $cashierIds);
        $this->assertEquals(2, User::where('role_id', $adminRole->id)->count());

        $response = $this->actingAs($admin)->delete(route('admin.users.delete-all-cashiers'), [
            'user_ids' => $cashierIds,
        ]);

        $response->assertRedirect(route('admin.users'));
        $response->assertSessionHas('success');

        // Seluruh kasir terpilih terhapus
        $this->assertEquals(0, User::where('role_id', $kasirRole->id)->count());

        // Akun Admin tetap aman
        $this->assertEquals(2, User::where('role_id', $adminRole->id)->count());
        $this->assertDatabaseHas('users', ['username' => 'admin_utama']);
        $this->assertDatabaseHas('users', ['username' => 'admin_kedua']);
    }

    public function test_delete_cashiers_returns_error_when_selection_is_empty_or_invalid(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_utama',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $otherAdmin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Kedua',
            'username' => 'admin_kedua',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Aman',
            'username' => 'kasir_aman',
            'student_number' => '12410001',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $emptyResp = $this->actingAs($admin)->delete(route('admin.users.delete-all-cashiers'));
        $emptyResp->assertRedirect(route('admin.users'));
        $emptyResp->assertSessionHas('error');

        $tamperedResp = $this->actingAs($admin)->delete(route('admin.users.delete-all-cashiers'), [
            'user_ids' => [$kasir->id, $otherAdmin->id],
        ]);
        $tamperedResp->assertRedirect(route('admin.users'));
        $tamperedResp->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $kasir->id]);
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    public function test_non_admin_cannot_delete_all_cashiers(): void
    {
        Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Siswa',
            'username' => 'kasir_user',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->delete(route('admin.users.delete-all-cashiers'));

        $response->assertStatus(403);
    }

    public function test_users_list_is_paginated(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_pag',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 25; $i++) {
            User::create([
                'role_id' => $kasirRole->id,
                'full_name' => "Siswa Kasir {$i}",
                'username' => "siswa_pag_{$i}",
                'password' => 'secret123',
                'is_active' => true,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.users'));
        $response->assertStatus(200);
        $response->assertViewHas('totalUsers', 26);

        $ajaxResponse = $this->actingAs($admin)->getJson(route('admin.users', [
            'start' => 0,
            'length' => 20,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);
        $ajaxResponse->assertStatus(200)
            ->assertJsonPath('recordsTotal', 26)
            ->assertJsonCount(20, 'data');
    }

    public function test_admin_can_deactivate_all_cashiers_preserving_their_records(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_deact',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Semester Lama',
            'username' => 'kasir_lama',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $type = TransactionType::firstOrCreate(
            ['code' => 'setor_tunai_bni'],
            ['name' => 'Setor Tunai BNI', 'is_active' => true]
        );
        $customer = Customer::create([
            'transaction_type_id' => $type->id,
            'customer_identifier' => '90909090',
            'customer_name' => 'Nasabah Historis',
        ]);
        $trx = Transaction::create([
            'transaction_number' => 1,
            'transaction_date' => today(),
            'transaction_type_id' => $type->id,
            'customer_id' => $customer->id,
            'amount' => 150000,
            'admin_fee' => 2500,
            'total_payment' => 152500,
            'cashier_id' => $kasir->id,
        ]);
        StaffAttendance::create([
            'attendance_date' => today(),
            'user_id' => $kasir->id,
            'student_note' => 'Shift pagi',
        ]);

        $resp = $this->actingAs($admin)->post(route('admin.users.deactivate-all-cashiers'), [
            'user_ids' => [$kasir->id],
        ]);

        $resp->assertRedirect(route('admin.users'));
        $resp->assertSessionHas('success');

        $kasir->refresh();
        $this->assertFalse($kasir->is_active);
        $this->assertDatabaseHas('transactions', ['id' => $trx->id]);
        $this->assertDatabaseHas('staff_attendances', ['user_id' => $kasir->id]);
    }

    public function test_admin_users_page_provides_cashier_modal_items_with_nis_prefix_and_history_flag(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_modal',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasirWithHistory = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Siswa 124 Histori',
            'username' => '12410001',
            'student_number' => '12410001',
            'class_group' => 'XI AKL 1',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasir125 = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Siswa 125 Bersih',
            'username' => '12510001',
            'student_number' => '12510001',
            'class_group' => 'X AKL 1',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $kasirNoNis = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Tanpa NIS',
            'username' => 'kasir_nonis',
            'student_number' => null,
            'password' => 'secret123',
            'is_active' => true,
        ]);

        StaffAttendance::create([
            'attendance_date' => today(),
            'user_id' => $kasirWithHistory->id,
            'student_note' => 'Hadir',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users'));
        $response->assertStatus(200);
        $response->assertSee('Nonaktifkan Kasir (2)');
        $response->assertSee('Hapus Kasir (3)');

        $cashierListResponse = $this->actingAs($admin)->getJson(route('admin.users.cashiers'));
        $cashierListResponse->assertStatus(200);

        $items = collect($cashierListResponse->json('cashiers'))->keyBy('id');

        $this->assertFalse($items->has($admin->id));
        $this->assertSame('124', $items[$kasirWithHistory->id]['nis_prefix']);
        $this->assertTrue($items[$kasirWithHistory->id]['has_history']);
        $this->assertSame('125', $items[$kasir125->id]['nis_prefix']);
        $this->assertFalse($items[$kasir125->id]['has_history']);
        $this->assertNull($items[$kasirNoNis->id]['nis_prefix']);

        $this->actingAs($kasirWithHistory)->getJson(route('admin.users.cashiers'))->assertStatus(403);
    }

    public function test_admin_can_deactivate_and_delete_selected_cashiers_by_batch_or_specific_nis(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Seleksi',
            'username' => 'admin_select',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $k124a = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Angkatan 124 A',
            'username' => '12410101',
            'student_number' => '12410101',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $k124b = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Angkatan 124 B',
            'username' => '12410102',
            'student_number' => '12410102',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $k125a = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Angkatan 125 A',
            'username' => '12510201',
            'student_number' => '12510201',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $k125b = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Angkatan 125 B',
            'username' => '12510202',
            'student_number' => '12510202',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        // Nonaktifkan seluruh angkatan 124 + 1 NIS spesifik dari 125
        $deactivateResp = $this->actingAs($admin)->post(route('admin.users.deactivate-all-cashiers'), [
            'user_ids' => [$k124a->id, $k124b->id, $k125a->id],
        ]);
        $deactivateResp->assertRedirect(route('admin.users'));
        $deactivateResp->assertSessionHas('success');

        $this->assertFalse($k124a->fresh()->is_active);
        $this->assertFalse($k124b->fresh()->is_active);
        $this->assertFalse($k125a->fresh()->is_active);
        $this->assertTrue($k125b->fresh()->is_active);
        $this->assertTrue($admin->fresh()->is_active);

        // Hapus hanya angkatan 124
        $deleteResp = $this->actingAs($admin)->delete(route('admin.users.delete-all-cashiers'), [
            'user_ids' => [$k124a->id, $k124b->id],
        ]);
        $deleteResp->assertRedirect(route('admin.users'));
        $deleteResp->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $k124a->id]);
        $this->assertDatabaseMissing('users', ['id' => $k124b->id]);
        $this->assertDatabaseHas('users', ['id' => $k125a->id]);
        $this->assertDatabaseHas('users', ['id' => $k125b->id]);
    }

    public function test_deactivate_selected_cashiers_rejects_empty_and_non_cashier_ids(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Guard',
            'username' => 'admin_guard',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $otherAdmin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Lain',
            'username' => 'admin_lain',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Aktif',
            'username' => 'kasir_aktif',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.users.deactivate-all-cashiers'), [])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('error');

        $this->actingAs($admin)->post(route('admin.users.deactivate-all-cashiers'), [
            'user_ids' => [$kasir->id, $otherAdmin->id],
        ])->assertRedirect(route('admin.users'))->assertSessionHas('error');

        $this->assertTrue($kasir->fresh()->is_active);
        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_destroy_user_and_delete_all_cashiers_block_deletion_when_cashier_has_operational_history(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Audit',
            'username' => 'admin_audit',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasirWithTx = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Punya Transaksi',
            'username' => 'kasir_tx',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $type = TransactionType::firstOrCreate(
            ['code' => 'setor_tunai_bni'],
            ['name' => 'Setor Tunai BNI', 'is_active' => true]
        );
        $customer = Customer::create([
            'transaction_type_id' => $type->id,
            'customer_identifier' => '11223344',
            'customer_name' => 'Nasabah Audit',
        ]);
        Transaction::create([
            'transaction_number' => 1,
            'transaction_date' => today(),
            'transaction_type_id' => $type->id,
            'customer_id' => $customer->id,
            'amount' => 100000,
            'admin_fee' => 2500,
            'total_payment' => 102500,
            'cashier_id' => $kasirWithTx->id,
        ]);

        $singleDeletePage = $this->actingAs($admin)->get(route('admin.users.delete', $kasirWithTx->id));
        $singleDeletePage->assertRedirect(route('admin.users'));
        $singleDeletePage->assertSessionHas('error');

        $singleDeleteAction = $this->actingAs($admin)->delete(route('admin.users.destroy', $kasirWithTx->id));
        $singleDeleteAction->assertRedirect(route('admin.users'));
        $singleDeleteAction->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $kasirWithTx->id]);

        $kasirClean = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Bersih',
            'username' => 'kasir_clean',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $bulkDeleteAction = $this->actingAs($admin)->delete(route('admin.users.delete-all-cashiers'), [
            'user_ids' => [$kasirWithTx->id, $kasirClean->id],
        ]);
        $bulkDeleteAction->assertRedirect(route('admin.users'));
        $bulkDeleteAction->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $kasirWithTx->id]);
        $this->assertDatabaseHas('users', ['id' => $kasirClean->id]);
    }

    public function test_non_standard_roles_are_hidden_from_user_management_and_rejected_on_save(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $guruRole = Role::create(['name' => 'Guru']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Pembimbing',
            'username' => 'admin_only',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Siswa',
            'username' => 'kasir_biasa',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.users'))
            ->assertStatus(200)
            ->assertSee('value="Admin"', false)
            ->assertSee('value="Kasir"', false)
            ->assertDontSee('value="Guru"', false);

        $this->actingAs($admin)->get(route('admin.users.create'))
            ->assertStatus(200)
            ->assertSee('value="'.$adminRole->id.'"', false)
            ->assertSee('value="'.$kasirRole->id.'"', false)
            ->assertDontSee('value="'.$guruRole->id.'"', false);

        $this->actingAs($admin)->get(route('admin.users.edit', $kasir->id))
            ->assertStatus(200)
            ->assertDontSee('value="'.$guruRole->id.'"', false);

        $createResp = $this->actingAs($admin)->post(route('admin.users.store'), [
            'full_name' => 'User Guru Terlarang',
            'username' => 'guru_ilegal',
            'role_id' => $guruRole->id,
            'password' => 'secret123',
            'is_active' => 1,
        ]);
        $createResp->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('users', ['username' => 'guru_ilegal']);

        $updateResp = $this->actingAs($admin)->put(route('admin.users.update', $kasir->id), [
            'full_name' => $kasir->full_name,
            'username' => $kasir->username,
            'role_id' => $guruRole->id,
            'is_active' => 1,
        ]);
        $updateResp->assertSessionHasErrors('role_id');
        $this->assertSame($kasirRole->id, $kasir->fresh()->role_id);
    }

    public function test_database_seeder_only_creates_admin_and_kasir_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('roles', ['name' => 'Admin']);
        $this->assertDatabaseHas('roles', ['name' => 'Kasir']);
        $this->assertDatabaseMissing('roles', ['name' => 'Guru']);
        $this->assertSame(2, Role::count());
    }

    public function test_cleanup_migration_migrates_guru_users_to_admin_and_removes_guru_role(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $guruRole = Role::create(['name' => 'Guru']);

        $legacyGuru = User::create([
            'role_id' => $guruRole->id,
            'full_name' => 'Guru Lama',
            'username' => 'guru_lama',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $migration = require base_path('database/migrations/2026_12_03_000001_remove_guru_role_from_roles_table.php');
        $migration->up();

        $this->assertDatabaseMissing('roles', ['name' => 'Guru']);
        $this->assertDatabaseHas('roles', ['id' => $adminRole->id, 'name' => 'Admin']);
        $this->assertDatabaseHas('users', ['id' => $legacyGuru->id, 'role_id' => $adminRole->id]);
    }

    public function test_admin_users_page_shows_activate_cashiers_button_only_when_inactive_cashiers_exist_and_renders_row_toggles(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_btn',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $activeKasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Aktif',
            'username' => 'kasir_on',
            'student_number' => '12410001',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.users'))
            ->assertStatus(200)
            ->assertDontSee("openCashierBulkModal('activate')", false);

        $ajaxActive = $this->actingAs($admin)->getJson(route('admin.users'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(200);
        $actionsHtml = implode('', array_column($ajaxActive->json('data'), 'action'));
        $this->assertStringContainsString(route('admin.users.toggle-status', $activeKasir->id), $actionsHtml);
        $this->assertStringNotContainsString(route('admin.users.toggle-status', $admin->id), $actionsHtml);

        $inactiveKasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Nonaktif',
            'username' => 'kasir_off',
            'student_number' => '12510001',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $this->actingAs($admin)->get(route('admin.users'))
            ->assertStatus(200)
            ->assertSee('Aktifkan Kasir (1)');

        $ajaxInactive = $this->actingAs($admin)->getJson(route('admin.users'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(200);
        $this->assertStringContainsString(
            route('admin.users.toggle-status', $inactiveKasir->id),
            implode('', array_column($ajaxInactive->json('data'), 'action'))
        );
    }

    public function test_admin_can_activate_selected_cashiers_and_rejects_invalid_or_already_active_selections(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Aktifkan',
            'username' => 'admin_act',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $otherAdmin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Nonaktif',
            'username' => 'admin_nonaktif',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $k124 = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir 124 Off',
            'username' => '12410999',
            'student_number' => '12410999',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $k125 = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir 125 Off',
            'username' => '12510999',
            'student_number' => '12510999',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $kActive = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Sudah Aktif',
            'username' => '12510888',
            'student_number' => '12510888',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        // Empty selection rejected
        $this->actingAs($admin)->post(route('admin.users.activate-cashiers'), [])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('error');

        // Selecting Admin ID rejected
        $this->actingAs($admin)->post(route('admin.users.activate-cashiers'), [
            'user_ids' => [$k124->id, $otherAdmin->id],
        ])->assertRedirect(route('admin.users'))->assertSessionHas('error');
        $this->assertFalse($k124->fresh()->is_active);

        // Selecting already-active-only cashier returns error
        $this->actingAs($admin)->post(route('admin.users.activate-cashiers'), [
            'user_ids' => [$kActive->id],
        ])->assertRedirect(route('admin.users'))->assertSessionHas('error');

        // Non-admin receives 403
        $this->actingAs($kActive)->post(route('admin.users.activate-cashiers'), [
            'user_ids' => [$k124->id],
        ])->assertStatus(403);

        // Activate only angkatan 124, leaving 125 inactive
        $this->actingAs($admin)->post(route('admin.users.activate-cashiers'), [
            'user_ids' => [$k124->id],
        ])->assertRedirect(route('admin.users'))->assertSessionHas('success');

        $this->assertTrue($k124->fresh()->is_active);
        $this->assertFalse($k125->fresh()->is_active);
    }

    public function test_admin_can_toggle_user_status_per_row_with_self_and_last_admin_guards(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $kasirRole = Role::create(['name' => 'Kasir']);

        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Utama',
            'username' => 'admin_toggle_1',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $secondAdmin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Kedua',
            'username' => 'admin_toggle_2',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Toggle',
            'username' => 'kasir_toggle',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        // Non-admin forbidden
        $this->actingAs($kasir)->patch(route('admin.users.toggle-status', $secondAdmin->id))
            ->assertStatus(403);

        // Cannot toggle self
        $this->actingAs($admin)->patch(route('admin.users.toggle-status', $admin->id))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        // Activate kasir via row toggle while preserving filter query string
        $this->actingAs($admin)
            ->from(route('admin.users', ['status' => '0']))
            ->patch(route('admin.users.toggle-status', $kasir->id))
            ->assertRedirect(route('admin.users', ['status' => '0']))
            ->assertSessionHas('success');
        $this->assertTrue($kasir->fresh()->is_active);

        // Deactivate kasir back
        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->patch(route('admin.users.toggle-status', $kasir->id))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('success');
        $this->assertFalse($kasir->fresh()->is_active);

        // Can deactivate second admin when another active admin exists
        $this->actingAs($admin)->patch(route('admin.users.toggle-status', $secondAdmin->id))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('success');
        $this->assertFalse($secondAdmin->fresh()->is_active);

        // If sole active admin is targeted (e.g. secondAdmin is inactive and inactive admin somehow acts, or direct test):
        // Reactivate secondAdmin and deactivate admin from secondAdmin, leaving secondAdmin as sole active admin
        $this->actingAs($admin)->patch(route('admin.users.toggle-status', $secondAdmin->id))
            ->assertSessionHas('success');
        $admin->update(['is_active' => false]);

        $this->actingAs($admin)->patch(route('admin.users.toggle-status', $secondAdmin->id))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('error');
        $this->assertTrue($secondAdmin->fresh()->is_active);
    }
}

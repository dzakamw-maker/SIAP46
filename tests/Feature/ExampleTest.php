<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('SIAP46');
        $response->assertSee('Daftar Layanan');
        $response->assertSee('Login Petugas');
    }

    public function test_guest_can_view_login_page(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Silakan masuk menggunakan akun Anda');
    }

    public function test_unauthenticated_user_redirected_to_login_when_accessing_admin(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_admin_visiting_home_sees_admin_dashboard(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Test',
            'username' => 'admintest',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/');

        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Total Transaksi Hari Ini');
    }

    public function test_authenticated_cashier_visiting_home_sees_cashier_dashboard(): void
    {
        $kasirRole = Role::create(['name' => 'Kasir']);
        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Test',
            'username' => 'kasirtest',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->get('/');

        $response->assertStatus(200);
        $response->assertSee('Input Transaksi');
    }

    public function test_dark_mode_toggle_and_theme_script_render_across_layouts(): void
    {
        $guestHome = $this->get('/');
        $guestHome->assertStatus(200);
        $guestHome->assertSee('data-theme-toggle', false);
        $guestHome->assertSee('window.toggleTheme', false);
        $guestHome->assertSee('dark:bg-[#14110F]', false);

        $login = $this->get('/login');
        $login->assertStatus(200);
        $login->assertSee('data-theme-toggle', false);
        $login->assertSee('dark:bg-[#1E1916]', false);

        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Dark',
            'username' => 'admindark',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $adminResponse = $this->actingAs($admin)->get('/');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('data-theme-toggle', false);
        $adminResponse->assertSee('dark:bg-ws-dark-card', false);

        $kasirRole = Role::create(['name' => 'Kasir']);
        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Dark',
            'username' => 'kasirdark',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasirResponse = $this->actingAs($kasir)->get('/');
        $kasirResponse->assertStatus(200);
        $kasirResponse->assertSee('data-theme-toggle', false);
        $kasirResponse->assertSee('dark:bg-ws-dark-card', false);
    }

    public function test_collapsible_sidebar_controls_render_in_admin_and_cashier_layouts(): void
    {
        $guestHome = $this->get('/');
        $guestHome->assertStatus(200);
        $guestHome->assertDontSee('id="appSidebar"', false);
        $guestHome->assertDontSee('aria-controls="appSidebar"', false);

        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Sidebar',
            'username' => 'adminsidebar',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $adminResponse = $this->actingAs($admin)->get('/');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('id="appSidebar"', false);
        $adminResponse->assertSee('aria-controls="appSidebar"', false);
        $adminResponse->assertSee('data-sidebar-backdrop', false);
        $adminResponse->assertSee('window.toggleSidebar', false);

        $kasirRole = Role::create(['name' => 'Kasir']);
        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Sidebar',
            'username' => 'kasirsidebar',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasirResponse = $this->actingAs($kasir)->get('/');
        $kasirResponse->assertStatus(200);
        $kasirResponse->assertSee('id="appSidebar"', false);
        $kasirResponse->assertSee('aria-controls="appSidebar"', false);
        $kasirResponse->assertSee('data-sidebar-backdrop', false);
        $kasirResponse->assertSee('window.toggleSidebar', false);
    }

    public function test_admin_sidebar_renders_collapsible_folders_and_auto_expands_active_folder(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Folder',
            'username' => 'adminfolder',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $dashboardResponse = $this->actingAs($admin)->get('/');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Laporan & Keuangan');
        $dashboardResponse->assertSee('Operasional');
        $dashboardResponse->assertSee('Master Data');
        $dashboardResponse->assertSee('siap46-admin-sidebar-folders', false);
        $dashboardResponse->assertDontSee('data-folder-active="true"', false);

        $transactionsResponse = $this->actingAs($admin)->get(route('admin.transactions'));
        $transactionsResponse->assertStatus(200);
        $transactionsHtml = $transactionsResponse->getContent();
        $this->assertMatchesRegularExpression('/data-folder-toggle="laporan-keuangan"\s+aria-expanded="true"/', $transactionsHtml);
        $this->assertMatchesRegularExpression('/data-folder-panel="laporan-keuangan"\s+data-folder-active="true"/', $transactionsHtml);
        $this->assertMatchesRegularExpression('/data-folder-toggle="operasional"\s+aria-expanded="false"/', $transactionsHtml);
        $this->assertMatchesRegularExpression('/data-folder-toggle="master-data"\s+aria-expanded="false"/', $transactionsHtml);

        $attendanceResponse = $this->actingAs($admin)->get(route('admin.attendance'));
        $attendanceResponse->assertStatus(200);
        $attendanceHtml = $attendanceResponse->getContent();
        $this->assertMatchesRegularExpression('/data-folder-toggle="operasional"\s+aria-expanded="true"/', $attendanceHtml);
        $this->assertMatchesRegularExpression('/data-folder-panel="operasional"\s+data-folder-active="true"/', $attendanceHtml);
        $this->assertMatchesRegularExpression('/data-folder-toggle="laporan-keuangan"\s+aria-expanded="false"/', $attendanceHtml);

        $usersCreateResponse = $this->actingAs($admin)->get(route('admin.users.create'));
        $usersCreateResponse->assertStatus(200);
        $usersCreateHtml = $usersCreateResponse->getContent();
        $this->assertMatchesRegularExpression('/data-folder-toggle="master-data"\s+aria-expanded="true"/', $usersCreateHtml);
        $this->assertMatchesRegularExpression('/data-folder-panel="master-data"\s+data-folder-active="true"/', $usersCreateHtml);
        $this->assertMatchesRegularExpression('/data-folder-toggle="laporan-keuangan"\s+aria-expanded="false"/', $usersCreateHtml);

        $kasirRole = Role::create(['name' => 'Kasir']);
        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Flat',
            'username' => 'kasirflat',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasirResponse = $this->actingAs($kasir)->get('/');
        $kasirResponse->assertStatus(200);
        $kasirResponse->assertDontSee('data-folder-toggle', false);
    }

    public function test_icon_rail_sidebar_attributes_and_tooltip_render_in_admin_and_cashier_layouts(): void
    {
        $adminRole = Role::create(['name' => 'Admin']);
        $admin = User::create([
            'role_id' => $adminRole->id,
            'full_name' => 'Admin Rail',
            'username' => 'adminrail',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $adminResponse = $this->actingAs($admin)->get('/');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('sidebarFloatingTooltip', false);
        $adminResponse->assertSee('aside.inert = !interactive', false);
        $adminResponse->assertSee('data-sidebar-header', false);
        $adminResponse->assertSee('data-sidebar-nav', false);
        $adminResponse->assertSee('data-sidebar-item', false);
        $adminResponse->assertSee('data-sidebar-footer', false);
        $adminResponse->assertSee('data-sidebar-expanded-only', false);
        $adminResponse->assertSee('data-sidebar-collapsed-only', false);
        $adminResponse->assertSee('data-sidebar-tooltip="Dashboard"', false);
        $adminResponse->assertSee('data-sidebar-tooltip="Laporan &amp; Keuangan"', false);
        $adminResponse->assertSee('data-sidebar-tooltip="Logout"', false);

        $kasirRole = Role::create(['name' => 'Kasir']);
        $kasir = User::create([
            'role_id' => $kasirRole->id,
            'full_name' => 'Kasir Rail',
            'username' => 'kasirrail',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $kasirResponse = $this->actingAs($kasir)->get('/');
        $kasirResponse->assertStatus(200);
        $kasirResponse->assertSee('sidebarFloatingTooltip', false);
        $kasirResponse->assertSee('data-sidebar-header', false);
        $kasirResponse->assertSee('data-sidebar-cashier-box', false);
        $kasirResponse->assertSee('data-sidebar-nav', false);
        $kasirResponse->assertSee('data-sidebar-item', false);
        $kasirResponse->assertSee('data-sidebar-footer', false);
        $kasirResponse->assertSee('data-sidebar-collapsed-only', false);
        $kasirResponse->assertSee('data-sidebar-tooltip="Kasir Aktif: Kasir Rail"', false);
        $kasirResponse->assertSee('data-sidebar-tooltip="Input Transaksi"', false);
        $kasirResponse->assertSee('data-sidebar-tooltip="Keluar / Tutup Shift"', false);
    }
}

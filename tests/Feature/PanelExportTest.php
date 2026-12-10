<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PanelExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function createUserWithRole(
        string $roleName,
        string $username,
        string $fullName,
        ?string $nis = null,
        ?string $classGroup = null,
        bool $isActive = true,
    ): User {
        $role = Role::firstOrCreate(['name' => $roleName]);

        return User::create([
            'role_id' => $role->id,
            'full_name' => $fullName,
            'student_number' => $nis,
            'class_group' => $classGroup,
            'username' => $username,
            'password' => 'secret123',
            'is_active' => $isActive,
        ]);
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readXlsxBinary(string $binaryContent): array
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'siap46_xlsx_');
        $this->assertNotFalse($tempFile);

        try {
            file_put_contents($tempFile, $binaryContent);
            $rawRows = IOFactory::load($tempFile)->getActiveSheet()->toArray(null, false, false, false);

            return array_map(
                static fn (array $row): array => array_map(static fn ($val): string => (string) ($val ?? ''), $row),
                $rawRows
            );
        } finally {
            if (is_string($tempFile) && file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    #[TestWith(['admin.users.export', 'excel'])]
    #[TestWith(['admin.users.export', 'pdf'])]
    #[TestWith(['admin.customers.export', 'excel'])]
    #[TestWith(['admin.customers.export', 'pdf'])]
    #[TestWith(['admin.services.export', 'excel'])]
    #[TestWith(['admin.services.export', 'pdf'])]
    #[TestWith(['kasir.transactions.export', 'excel'])]
    #[TestWith(['kasir.transactions.export', 'pdf'])]
    public function test_guest_is_redirected_to_login_for_all_new_exports(string $routeName, string $format): void
    {
        $this->get(route($routeName, ['format' => $format]))
            ->assertRedirect(route('login'));
    }

    #[TestWith(['admin.users.export'])]
    #[TestWith(['admin.customers.export'])]
    #[TestWith(['admin.services.export'])]
    public function test_cashier_cannot_access_admin_master_exports(string $routeName): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_test', 'Kasir Test');

        $this->actingAs($cashier)
            ->get(route($routeName, ['format' => 'excel']))
            ->assertForbidden();
    }

    public function test_admin_cannot_access_cashier_transaction_export(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_test', 'Admin Test');

        $this->actingAs($admin)
            ->get(route('kasir.transactions.export', ['format' => 'excel']))
            ->assertForbidden();
    }

    public function test_admin_can_export_users_to_excel_and_pdf_with_active_filters(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin1', 'Admin Utama');
        $this->createUserWithRole('Kasir', 'kasir1', 'Budi Santoso', '24001', 'XI AKL 1', true);
        $this->createUserWithRole('Kasir', 'kasir2', 'Citra Dewi', '24002', 'XI AKL 2', false);

        $excelResponse = $this->actingAs($admin)->get(route('admin.users.export', [
            'format' => 'excel',
            'role' => 'Kasir',
            'status' => '1',
        ]));

        $excelResponse->assertOk();
        $excelResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $rows = $this->readXlsxBinary($excelResponse->streamedContent());
        $flattened = implode("\n", array_map(static fn (array $r): string => implode('|', $r), $rows));

        $this->assertStringContainsString('NIS|Kelas|Status', $flattened);
        $this->assertStringContainsString('Budi Santoso|kasir1|Kasir|24001|XI AKL 1|Aktif', $flattened);
        $this->assertStringNotContainsString('Citra Dewi', $flattened);
        $this->assertStringNotContainsString('Admin Utama|admin1', $flattened);

        $pdfResponse = $this->actingAs($admin)->get(route('admin.users.export', [
            'format' => 'pdf',
            'approver_name' => 'Ibu Kepala Jurusan',
        ]));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_export_customers_to_excel_and_pdf_with_active_filters(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin1', 'Admin Utama');
        $sppType = TransactionType::create([
            'code' => 'spp',
            'name' => 'Pembayaran SPP',
            'default_admin_fee' => 2500,
            'default_agent_fee' => 1500,
            'is_active' => true,
        ]);

        Customer::create([
            'transaction_type_id' => $sppType->id,
            'customer_name' => 'Andi Pratama',
            'customer_identifier' => '98844565001',
            'is_default' => true,
        ]);

        Customer::create([
            'transaction_type_id' => $sppType->id,
            'customer_name' => 'Siti Aminah',
            'customer_identifier' => '98844565002',
            'is_default' => false,
        ]);

        $excelResponse = $this->actingAs($admin)->get(route('admin.customers.export', [
            'format' => 'excel',
            'is_default' => '1',
        ]));

        $excelResponse->assertOk();
        $excelResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $rows = $this->readXlsxBinary($excelResponse->streamedContent());
        $flattened = implode("\n", array_map(static fn (array $r): string => implode('|', $r), $rows));

        $this->assertStringContainsString('Andi Pratama|Pembayaran SPP|98844565001|Default', $flattened);
        $this->assertStringNotContainsString('Siti Aminah', $flattened);

        $pdfResponse = $this->actingAs($admin)->get(route('admin.customers.export', ['format' => 'pdf']));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_export_services_to_excel_and_pdf(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin1', 'Admin Utama');
        Setting::setValue(Setting::STAMP_SELLING_PRICE, '12000');

        TransactionType::updateOrCreate(
            ['code' => 'transfer_bni'],
            [
                'name' => 'Transfer BNI',
                'default_admin_fee' => 5000,
                'default_agent_fee' => 2500,
                'description' => 'Transfer sesama BNI',
                'is_active' => true,
            ]
        );

        TransactionType::updateOrCreate(
            ['code' => 'materai'],
            [
                'name' => 'Pembelian Materai 10.000',
                'default_admin_fee' => 0,
                'default_agent_fee' => 0,
                'is_active' => true,
            ]
        );

        $excelResponse = $this->actingAs($admin)->get(route('admin.services.export', ['format' => 'excel']));
        $excelResponse->assertOk();
        $excelResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $rows = $this->readXlsxBinary($excelResponse->streamedContent());
        $flattened = implode("\n", array_map(static fn (array $r): string => implode('|', $r), $rows));

        $this->assertStringContainsString('Transfer BNI|transfer_bni|5000|2500|Transfer sesama BNI|Aktif', $flattened);
        $this->assertStringContainsString('Pembelian Materai 10.000|materai|0|0|Harga jual Rp 12.000|Aktif', $flattened);

        $pdfResponse = $this->actingAs($admin)->get(route('admin.services.export', ['format' => 'pdf']));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }

    public function test_cashier_can_export_transactions_to_excel_and_pdf_with_active_filters(): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir1', 'Kasir Satu', '24001', 'XI AKL 1');
        $type = TransactionType::updateOrCreate(
            ['code' => 'tarik_tunai'],
            [
                'name' => 'Tarik Tunai',
                'default_admin_fee' => 5000,
                'default_agent_fee' => 2500,
                'is_active' => true,
            ]
        );
        $customer = Customer::create([
            'transaction_type_id' => $type->id,
            'customer_name' => 'Rudi Hartono',
            'customer_identifier' => '0123456789',
            'is_default' => true,
        ]);

        Transaction::create([
            'transaction_number' => 101,
            'transaction_date' => '2026-12-09',
            'transaction_type_id' => $type->id,
            'customer_id' => $customer->id,
            'cashier_id' => $cashier->id,
            'amount' => 100000,
            'admin_fee' => 5000,
            'agent_fee' => 2500,
            'total_payment' => 105000,
        ]);

        Transaction::create([
            'transaction_number' => 102,
            'transaction_date' => '2026-12-01',
            'transaction_type_id' => $type->id,
            'customer_id' => $customer->id,
            'cashier_id' => $cashier->id,
            'amount' => 200000,
            'admin_fee' => 5000,
            'agent_fee' => 2500,
            'total_payment' => 205000,
        ]);

        $excelResponse = $this->actingAs($cashier)->get(route('kasir.transactions.export', [
            'format' => 'excel',
            'start_date' => '2026-12-09',
            'end_date' => '2026-12-09',
        ]));

        $excelResponse->assertOk();
        $excelResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $rows = $this->readXlsxBinary($excelResponse->streamedContent());
        $flattened = implode("\n", array_map(static fn (array $r): string => implode('|', $r), $rows));

        $this->assertStringContainsString('#101|09/12/2026|Rudi Hartono|0123456789|Tarik Tunai|Kasir Satu|100000|5000|105000', $flattened);
        $this->assertStringNotContainsString('#102', $flattened);

        $pdfResponse = $this->actingAs($cashier)->get(route('kasir.transactions.export', [
            'format' => 'pdf',
            'start_date' => '2026-12-09',
            'end_date' => '2026-12-09',
            'approver_name' => 'Kepala Loket',
        ]));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DailyRecap;
use App\Models\Role;
use App\Models\StaffAttendance;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function createUserWithRole(string $roleName, string $username, string $fullName, ?string $nis = null, ?string $classGroup = null): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);

        return User::create([
            'role_id' => $role->id,
            'full_name' => $fullName,
            'student_number' => $nis,
            'class_group' => $classGroup,
            'username' => $username,
            'password' => 'secret123',
            'is_active' => true,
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

    public function test_guest_is_redirected_to_login_when_accessing_admin_exports(): void
    {
        $response = $this->get(route('admin.transactions.export', ['format' => 'excel']));

        $response->assertRedirect(route('login'));
    }

    #[TestWith(['admin.transactions.export', 'excel'])]
    #[TestWith(['admin.transactions.export', 'pdf'])]
    #[TestWith(['admin.eod.export', 'excel'])]
    #[TestWith(['admin.eod.export', 'pdf'])]
    #[TestWith(['admin.attendance.export', 'excel'])]
    #[TestWith(['admin.attendance.export', 'pdf'])]
    public function test_cashier_cannot_access_admin_export_endpoints(string $routeName, string $format): void
    {
        $cashier = $this->createUserWithRole('Kasir', 'kasir_denied', 'Kasir Siswa');

        $response = $this->actingAs($cashier)->get(route($routeName, ['format' => $format]));

        $response->assertForbidden();
    }

    public function test_invalid_export_format_returns_not_found(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_404', 'Guru Pembimbing');

        $response = $this->actingAs($admin)->get('/admin/transactions/export/docx');

        $response->assertNotFound();
    }

    public function test_transactions_filter_rejects_end_date_before_start_date(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_val', 'Guru Pembimbing');

        $response = $this->actingAs($admin)
            ->from(route('admin.transactions'))
            ->get(route('admin.transactions', [
                'start_date' => '2026-11-25',
                'end_date' => '2026-11-10',
            ]));

        $response->assertRedirect(route('admin.transactions'));
        $response->assertSessionHasErrors([
            'end_date' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);
    }

    public function test_admin_transactions_page_filters_rows_and_preserves_query_on_export_links(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_trx_ui', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_trx_ui', 'Siti Aminah');
        $setorType = TransactionType::firstOrCreate(['code' => 'setor_tunai_bni'], ['name' => 'Setor Tunai BNI', 'is_active' => true]);
        $tarikType = TransactionType::firstOrCreate(['code' => 'tarik_tunai'], ['name' => 'Tarik Tunai', 'is_active' => true]);

        $customerA = Customer::create([
            'transaction_type_id' => $setorType->id,
            'customer_identifier' => '081234567890',
            'customer_name' => 'Nasabah Masuk Filter',
        ]);
        $customerB = Customer::create([
            'transaction_type_id' => $tarikType->id,
            'customer_identifier' => '99887766',
            'customer_name' => 'Nasabah Luar Filter',
        ]);

        Transaction::create([
            'transaction_number' => 11,
            'transaction_date' => '2026-11-15',
            'transaction_type_id' => $setorType->id,
            'customer_id' => $customerA->id,
            'amount' => 150000,
            'admin_fee' => 2500,
            'total_payment' => 152500,
            'bni_balance_after' => 5000000,
            'cashier_id' => $cashier->id,
        ]);

        Transaction::create([
            'transaction_number' => 12,
            'transaction_date' => '2026-11-01',
            'transaction_type_id' => $tarikType->id,
            'customer_id' => $customerB->id,
            'amount' => 300000,
            'admin_fee' => 3000,
            'total_payment' => 303000,
            'bni_balance_after' => 5300000,
            'cashier_id' => $cashier->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.transactions', [
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-20',
            'transaction_type_id' => $setorType->id,
        ]));

        $response->assertOk();
        $response->assertSee('Export Excel');
        $response->assertSee('Export PDF');
        $response->assertSee('/admin/transactions/export/excel?', false);
        $response->assertSee('start_date=2026-11-10', false);
        $response->assertSee('/admin/transactions/export/pdf?', false);

        $ajaxResponse = $this->actingAs($admin)->getJson(route('admin.transactions', [
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-20',
            'transaction_type_id' => $setorType->id,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);

        $ajaxResponse->assertOk();
        $ajaxResponse->assertSee('Nasabah Masuk Filter');
        $ajaxResponse->assertDontSee('Nasabah Luar Filter');
    }

    public function test_admin_can_export_filtered_transactions_to_excel_safely(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_trx_xls', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_trx_xls', 'Andi Pratama');
        $type = TransactionType::firstOrCreate(['code' => 'topup_dana'], ['name' => 'TOPUP-DANA', 'is_active' => true]);

        $customerIn = Customer::create([
            'transaction_type_id' => $type->id,
            'customer_identifier' => '081200009999',
            'customer_name' => 'Budi Santoso',
        ]);
        $customerOut = Customer::create([
            'transaction_type_id' => $type->id,
            'customer_identifier' => '089988776655',
            'customer_name' => 'Citra Lama',
        ]);

        Transaction::create([
            'transaction_number' => 5,
            'transaction_date' => '2026-11-20',
            'transaction_type_id' => $type->id,
            'customer_id' => $customerIn->id,
            'amount' => 100000,
            'admin_fee' => 2000,
            'total_payment' => 102000,
            'bni_balance_after' => 4900000,
            'cashier_id' => $cashier->id,
            'notes' => '=SUM(1,2)',
        ]);

        Transaction::create([
            'transaction_number' => 6,
            'transaction_date' => '2026-10-15',
            'transaction_type_id' => $type->id,
            'customer_id' => $customerOut->id,
            'amount' => 250000,
            'admin_fee' => 2000,
            'total_payment' => 252000,
            'bni_balance_after' => 4650000,
            'cashier_id' => $cashier->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.transactions.export', [
            'format' => 'excel',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('attachment; filename="laporan_transaksi_', (string) $response->headers->get('Content-Disposition'));

        $rows = $this->readXlsxBinary($response->streamedContent());
        $flattened = array_map(static fn (array $r): string => implode(' | ', $r), $rows);
        $joined = implode("\n", $flattened);

        $this->assertStringContainsString('Laporan Transaksi — SIAP46 Agen BNI 46 Sekolah', $joined);
        $this->assertStringContainsString('Budi Santoso', $joined);
        $this->assertStringContainsString('081200009999', $joined);
        $this->assertStringContainsString('=SUM(1,2)', $joined);
        $this->assertStringContainsString('102000', $joined);
        $this->assertStringNotContainsString('Citra Lama', $joined);
    }

    public function test_admin_can_export_filtered_transactions_to_pdf(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_trx_pdf', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_trx_pdf', 'Dewi Lestari');
        $type = TransactionType::firstOrCreate(['code' => 'bayar_spp'], ['name' => 'Bayar SPP', 'is_active' => true]);

        $customer = Customer::create([
            'transaction_type_id' => $type->id,
            'customer_identifier' => '988445651234',
            'customer_name' => 'Rizky Ramadhan',
        ]);

        Transaction::create([
            'transaction_number' => 1,
            'transaction_date' => '2026-11-22',
            'transaction_type_id' => $type->id,
            'customer_id' => $customer->id,
            'amount' => 450000,
            'admin_fee' => 2500,
            'total_payment' => 452500,
            'bni_balance_after' => 9550000,
            'cashier_id' => $cashier->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.transactions.export', [
            'format' => 'pdf',
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-25',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('laporan_transaksi_', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_admin_can_filter_and_export_eod_to_excel_and_pdf(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_eod_exp', 'Guru Pembimbing');
        $cashier = $this->createUserWithRole('Kasir', 'kasir_eod_exp', 'Bagas Saputra', '102030', 'XI AKL 1');

        DailyRecap::create([
            'recap_date' => '2026-11-21',
            'opening_bni_balance' => 10000000,
            'opening_cash_balance' => 500000,
            'bni_balance_remaining' => 8500000,
            'cash_amount' => 2005000,
            'stamp_remaining_value' => 15,
            'total' => 10655000,
            'opened_by' => $cashier->id,
            'recorded_by' => $cashier->id,
            'verified_by' => $admin->id,
            'is_closed' => true,
            'notes' => 'Rekap Terverifikasi',
        ]);

        DailyRecap::create([
            'recap_date' => '2026-11-22',
            'opening_bni_balance' => 8500000,
            'opening_cash_balance' => 300000,
            'bni_balance_remaining' => 8000000,
            'cash_amount' => 805000,
            'stamp_remaining_value' => 12,
            'total' => 8925000,
            'opened_by' => $cashier->id,
            'recorded_by' => $cashier->id,
            'verified_by' => null,
            'is_closed' => true,
            'notes' => 'Belum Dicek Guru',
        ]);

        $pageResponse = $this->actingAs($admin)->getJson(route('admin.eod', ['verification_status' => 'verified']), ['X-Requested-With' => 'XMLHttpRequest']);
        $pageResponse->assertOk();
        $pageResponse->assertSee('Rekap Terverifikasi');
        $pageResponse->assertDontSee('Belum Dicek Guru');

        $excelResponse = $this->actingAs($admin)->get(route('admin.eod.export', [
            'format' => 'excel',
            'verification_status' => 'verified',
        ]));

        $excelResponse->assertOk();
        $excelResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $rows = $this->readXlsxBinary($excelResponse->streamedContent());
        $joined = implode("\n", array_map(static fn (array $r): string => implode(' | ', $r), $rows));

        $this->assertStringContainsString('Rekap Terverifikasi', $joined);
        $this->assertStringContainsString('8500000', $joined);
        $this->assertStringNotContainsString('Belum Dicek Guru', $joined);

        $pdfResponse = $this->actingAs($admin)->get(route('admin.eod.export', [
            'format' => 'pdf',
            'verification_status' => 'pending',
        ]));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('rekap_harian_eod_', (string) $pdfResponse->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }

    public function test_admin_can_filter_and_export_attendance_to_excel_and_pdf(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_att_exp', 'Guru Pembimbing');
        $cashierA = $this->createUserWithRole('Kasir', 'kasir_att_a', 'Nadia Putri', '00441122', 'XI AKL 2');
        $cashierB = $this->createUserWithRole('Kasir', 'kasir_att_b', 'Raka Wijaya', '00441199', 'XI RPL 1');

        StaffAttendance::create([
            'attendance_date' => '2026-11-24',
            'user_id' => $cashierA->id,
            'checked_in_at' => '2026-11-24 07:30:00',
            'checked_out_at' => '2026-11-24 12:25:00',
            'student_note' => 'Shift pagi tertib',
            'teacher_note' => 'Bagus',
        ]);

        StaffAttendance::create([
            'attendance_date' => '2026-11-24',
            'user_id' => $cashierB->id,
            'checked_in_at' => '2026-11-24 12:30:00',
            'checked_out_at' => null,
            'student_note' => 'Shift siang lancar',
            'teacher_note' => null,
        ]);

        $pageResponse = $this->actingAs($admin)->getJson(route('admin.attendance', [
            'cashier_id' => $cashierA->id,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);
        $pageResponse->assertOk();
        $pageResponse->assertSee('07:30 WIB');
        $pageResponse->assertSee('12:25 WIB');
        $pageResponse->assertSee('4j 55m');
        $pageResponse->assertSee('Shift pagi tertib');
        $pageResponse->assertDontSee('Shift siang lancar');

        $excelResponse = $this->actingAs($admin)->get(route('admin.attendance.export', [
            'format' => 'excel',
            'cashier_id' => $cashierA->id,
        ]));

        $excelResponse->assertOk();
        $excelResponse->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $rows = $this->readXlsxBinary($excelResponse->streamedContent());
        $joined = implode("\n", array_map(static fn (array $r): string => implode(' | ', $r), $rows));

        $this->assertStringContainsString('Nadia Putri', $joined);
        $this->assertStringContainsString('00441122', $joined);
        $this->assertStringContainsString('07:30 WIB', $joined);
        $this->assertStringContainsString('12:25 WIB', $joined);
        $this->assertStringContainsString('4j 55m', $joined);
        $this->assertStringContainsString('Shift pagi tertib', $joined);
        $this->assertStringNotContainsString('Raka Wijaya', $joined);

        $pdfResponse = $this->actingAs($admin)->get(route('admin.attendance.export', [
            'format' => 'pdf',
            'search' => 'Nadia',
        ]));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('rekap_presensi_', (string) $pdfResponse->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }

    public function test_export_prints_timestamp_in_wib_timezone(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_tz', 'Guru Pembimbing');
        $this->travelTo(Carbon::create(2026, 11, 29, 13, 56, 0, 'UTC'));

        $response = $this->actingAs($admin)->get(route('admin.eod.export', ['format' => 'excel']));

        $response->assertOk();
        $rows = $this->readXlsxBinary($response->streamedContent());
        $joined = implode("\n", array_map(static fn (array $r): string => implode(' | ', $r), $rows));

        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertStringContainsString('29/11/2026 20:56 WIB', $joined);
    }

    public function test_admin_pdf_export_uses_custom_approver_name_and_falls_back_when_blank(): void
    {
        $admin = $this->createUserWithRole('Admin', 'admin_approver', 'Guru Pembimbing');

        $pageResponse = $this->actingAs($admin)->get(route('admin.transactions'));
        $pageResponse->assertOk();
        $pageResponse->assertSee('data-pdf-export', false);
        $pageResponse->assertSee('id="pdf-approver-modal"', false);

        $capturedApprovers = [];
        View::composer('admin.exports.eod-pdf', function ($view) use (&$capturedApprovers): void {
            $capturedApprovers[] = $view->getData()['approverName'] ?? null;
        });

        $customResponse = $this->actingAs($admin)->get(route('admin.eod.export', [
            'format' => 'pdf',
            'approver_name' => '  Drs. Hendra Wijaya  ',
        ]));

        $customResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $customResponse->getContent());

        $blankResponse = $this->actingAs($admin)->get(route('admin.eod.export', [
            'format' => 'pdf',
            'approver_name' => '   ',
        ]));

        $blankResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $blankResponse->getContent());

        $this->assertSame([
            'Drs. Hendra Wijaya',
            'Guru Pembimbing / Administrator',
        ], $capturedApprovers);

        $renderedCustom = view('admin.exports.layout', [
            'reportTitle' => 'Test Laporan',
            'metadata' => ['Tanggal' => '05/12/2026'],
            'approverName' => 'Drs. Hendra Wijaya',
        ])->render();

        $this->assertStringContainsString('Drs. Hendra Wijaya', $renderedCustom);
        $this->assertStringNotContainsString('Guru Pembimbing / Administrator', $renderedCustom);

        $renderedDefault = view('admin.exports.layout', [
            'reportTitle' => 'Test Laporan',
            'metadata' => ['Tanggal' => '05/12/2026'],
            'approverName' => '',
        ])->render();

        $this->assertStringContainsString('Guru Pembimbing / Administrator', $renderedDefault);
    }
}

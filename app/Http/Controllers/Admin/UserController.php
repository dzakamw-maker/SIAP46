<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\ReportExportService;
use App\Services\UserImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Controller Admin untuk manajemen akun pengguna (CRUD, impor massal spreadsheet, dan aktivasi/nonaktif kasir).
 */
class UserController extends Controller
{
    private const ALLOWED_ROLES = ['Admin', 'Kasir'];

    /**
     * Tampilkan daftar pengguna atau layani permintaan DataTables AJAX.
     */
    public function users(Request $request): View|JsonResponse
    {
        [$baseQuery, $search, $selectedRole, $selectedStatus, $roles] = $this->buildUsersFilterQuery($request);

        if ($request->ajax()) {
            return DataTables::eloquent($baseQuery)
                ->addColumn('full_name_badge', static function (User $user): string {
                    $name = e($user->full_name);
                    if ($user->id === auth()->id()) {
                        return $name.' <span class="ml-1 text-xs text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-500/15 px-2 py-0.5 rounded font-normal border border-teal-200 dark:border-teal-500/30">Anda</span>';
                    }

                    return $name;
                })
                ->addColumn('role_badge', static function (User $user): string {
                    $roleName = $user->role?->name ?? '-';
                    $roleBadge = ($roleName === 'Admin')
                        ? 'bg-teal-100 text-teal-800 dark:bg-teal-500/15 dark:text-teal-300'
                        : 'bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-300';

                    return '<span class="'.$roleBadge.' text-xs px-2.5 py-0.5 rounded font-medium">'.e($roleName).'</span>';
                })
                ->addColumn('student_info', static fn (User $user): string => $user->student_number ? e($user->student_number.' / '.$user->class_group) : '-')
                ->addColumn('status_label', static function (User $user): string {
                    if ($user->is_active) {
                        return '<span class="text-green-600 dark:text-emerald-400 font-medium">Aktif</span>';
                    }

                    return '<span class="text-red-600 dark:text-red-400 font-medium">Nonaktif</span>';
                })
                ->addColumn('action', static function (User $user): string {
                    $editLink = '<a href="'.route('admin.users.edit', $user->id).'" class="text-blue-600 dark:text-blue-400 hover:underline font-medium">Edit</a>';
                    if ($user->id === auth()->id()) {
                        return '<div class="flex items-center space-x-3">'.$editLink.'</div>';
                    }

                    $toggleClass = $user->is_active ? 'text-amber-600 dark:text-amber-400' : 'text-teal-600 dark:text-teal-400';
                    $toggleLabel = $user->is_active ? 'Nonaktifkan' : 'Aktifkan';
                    $toggleForm = '<form method="POST" action="'.route('admin.users.toggle-status', $user->id).'" class="inline">'
                        .csrf_field().method_field('PATCH')
                        .'<button type="submit" class="'.$toggleClass.' hover:underline font-medium cursor-pointer">'.$toggleLabel.'</button>'
                        .'</form>';
                    $deleteLink = '<a href="'.route('admin.users.delete', $user->id).'" class="text-red-600 dark:text-red-400 hover:underline font-medium">Hapus</a>';

                    return '<div class="flex items-center space-x-3">'.$editLink.$toggleForm.$deleteLink.'</div>';
                })
                ->rawColumns(['full_name_badge', 'role_badge', 'status_label', 'action'])
                ->toJson();
        }

        $totalUsers = $baseQuery->count();

        $cashierQuery = User::whereRelation('role', 'name', 'Kasir')
            ->where('id', '!=', auth()->id() ?? 0);
        $cashierCount = (clone $cashierQuery)->count();
        $activeCashierCount = (clone $cashierQuery)->where('is_active', true)->count();
        $inactiveCashierCount = $cashierCount - $activeCashierCount;

        return view('admin.users', compact(
            'totalUsers',
            'search',
            'selectedRole',
            'selectedStatus',
            'roles',
            'cashierCount',
            'activeCashierCount',
            'inactiveCashierCount'
        ));
    }

    /**
     * Ekspor daftar user ke format Excel atau PDF sesuai filter yang sedang aktif.
     */
    public function exportUsers(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        [$baseQuery, $search, $selectedRole, $selectedStatus] = $this->buildUsersFilterQuery($request);

        $users = $baseQuery->get();

        $filterNotes = [];
        if ($search !== '') {
            $filterNotes[] = 'Cari: "'.$search.'"';
        }
        if ($selectedRole !== '') {
            $filterNotes[] = 'Role: '.$selectedRole;
        }
        if ($selectedStatus !== null && $selectedStatus !== '') {
            $filterNotes[] = 'Status: '.((string) $selectedStatus === '1' ? 'Aktif' : 'Nonaktif');
        }

        $metadata = $exporter->buildMetadata(
            'Semua Data',
            $filterNotes,
            $users->count().' pengguna',
        );

        $dateSlug = now()->format('Y-m-d_His');

        if ($format === 'excel') {
            $headers = [
                'No',
                'Nama Lengkap',
                'Username',
                'Role',
                'NIS',
                'Kelas',
                'Status',
            ];

            $rows = $users->values()->map(static function (User $user, int $index): array {
                return [
                    $index + 1,
                    $user->full_name,
                    $user->username,
                    $user->role?->name ?? '-',
                    $user->student_number ?: '-',
                    $user->class_group ?: '-',
                    $user->is_active ? 'Aktif' : 'Nonaktif',
                ];
            })->all();

            return $exporter->downloadExcel(
                "laporan_user_{$dateSlug}.xlsx",
                'Daftar Akun Pengguna — SIAP46 Agen BNI 46 Sekolah',
                $metadata,
                $headers,
                $rows,
                [],
                [0],
            );
        }

        $adminCount = $users->filter(static fn (User $u): bool => $u->role?->name === 'Admin')->count();
        $cashierCount = $users->filter(static fn (User $u): bool => $u->role?->name === 'Kasir')->count();
        $activeCount = $users->where('is_active', true)->count();

        return $exporter->downloadPdf(
            "laporan_user_{$dateSlug}.pdf",
            'admin.exports.users-pdf',
            [
                'reportTitle' => 'Daftar Akun Pengguna SIAP46',
                'metadata' => $metadata,
                'users' => $users,
                'summary' => [
                    'total' => $users->count(),
                    'admin' => $adminCount,
                    'cashier' => $cashierCount,
                    'active' => $activeCount,
                    'inactive' => $users->count() - $activeCount,
                ],
            ],
            'portrait',
        );
    }

    /**
     * Menyusun query filter daftar pengguna beserta nilai filter aktif untuk tampilan dan ekspor.
     *
     * @return array{0: Builder<User>, 1: string, 2: string, 3: mixed, 4: Collection<int, Role>}
     */
    private function buildUsersFilterQuery(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $selectedRole = trim((string) $request->query('role', ''));
        $selectedStatus = $request->query('status');

        $roles = $this->availableRoles();
        $adminRoleId = $roles->firstWhere('name', 'Admin')?->id;

        $baseQuery = User::with('role')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%")
                        ->orWhere('class_group', 'like', "%{$search}%");
                });
            })
            ->when($selectedRole !== '', function ($query) use ($selectedRole): void {
                $query->whereRelation('role', 'name', $selectedRole);
            })
            ->when($selectedStatus !== null && $selectedStatus !== '', function ($query) use ($selectedStatus): void {
                $query->where('is_active', (bool) $selectedStatus);
            })
            ->orderByRaw('
                CASE
                    WHEN users.id = ? THEN 0
                    WHEN role_id = ? THEN 1
                    ELSE 2
                END
            ', [auth()->id() ?? 0, $adminRoleId ?? 0])
            ->latest('id');

        return [$baseQuery, $search, $selectedRole, $selectedStatus, $roles];
    }

    /**
     * Kembalikan daftar seluruh akun Kasir beserta status aktifnya untuk pilihan aksi massal.
     */
    public function cashierOptions(): JsonResponse
    {
        $cashierUsers = User::whereRelation('role', 'name', 'Kasir')
            ->where('id', '!=', auth()->id() ?? 0)
            ->orderByRaw("CASE WHEN student_number IS NULL OR student_number = '' THEN 1 ELSE 0 END")
            ->orderBy('student_number')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'username', 'student_number', 'class_group', 'is_active']);

        $historyIdsMap = array_flip(User::idsWithOperationalHistory($cashierUsers->pluck('id')));

        $cashiers = $cashierUsers->map(fn (User $cashier): array => [
            'id' => $cashier->id,
            'full_name' => $cashier->full_name,
            'username' => $cashier->username,
            'student_number' => $cashier->student_number,
            'nis_prefix' => self::extractNisPrefix($cashier->student_number),
            'class_group' => $cashier->class_group,
            'is_active' => (bool) $cashier->is_active,
            'has_history' => isset($historyIdsMap[$cashier->id]),
        ])->values();

        return response()->json(['cashiers' => $cashiers]);
    }

    /**
     * Tampilkan halaman form tambah pengguna baru.
     */
    public function createUser(): View
    {
        $roles = $this->availableRoles();

        return view('admin.users-create', compact('roles'));
    }

    /**
     * Validasi dan simpan akun pengguna baru ke database.
     */
    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'role_id' => ['required', $this->allowedRoleRule()],
            'student_number' => ['nullable', 'string', 'max:50'],
            'class_group' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['required', 'boolean'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan, silakan pilih username lain.',
            'role_id.required' => 'Role wajib dipilih.',
            'role_id.exists' => 'Role yang dipilih tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal harus 6 karakter.',
        ]);

        User::create($validated);

        return redirect()->route('admin.users')->with('success', 'User '.$validated['full_name'].' berhasil ditambahkan!');
    }

    /**
     * Unduh template Excel (.xlsx) untuk impor akun Kasir secara massal.
     */
    public function downloadUserTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_siswa_kasir.csv"',
        ];

        return response()->stream(function (): void {
            $handle = fopen('php://output', 'w');
            // Tulis UTF-8 BOM agar Excel membukanya langsung rapi terpisah kolom
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Nama Siswa', 'NIS', 'Kelas', 'Username', 'Password'], ',');
            fputcsv($handle, ['Agus Setiawan', '123456789', 'XI RPL 1', 'agus.setiawan', 'password'], ',');
            fputcsv($handle, ['Budi Santoso', '123456790', 'XI RPL 1', 'budi.santoso', 'password'], ',');
            fputcsv($handle, ['Dewi Lestari', '123456791', 'XI RPL 2', 'dewi.lestari', 'password'], ',');

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Proses impor akun Kasir dari file Excel/CSV melalui UserImportService.
     */
    public function importUsers(Request $request, UserImportService $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'default_password' => ['nullable', 'string', 'min:6'],
        ], [
            'file.required' => 'File spreadsheet (Excel / CSV) wajib dipilih.',
            'file.mimes' => 'Format file harus berupa Excel (.xlsx) atau .csv.',
            'file.max' => 'Ukuran file maksimal adalah 5MB.',
            'default_password.min' => 'Password default minimal harus 6 karakter.',
        ]);

        $fallbackPassword = $request->filled('default_password')
            ? (string) $request->input('default_password')
            : null;

        $result = $importer->importFromSpreadsheet($request->file('file'), $fallbackPassword);

        if (! $result['ok']) {
            return back()->with('error', $result['error']);
        }

        return redirect()->route('admin.users')->with('success', $result['message']);
    }

    /**
     * Tampilkan halaman form edit data pengguna.
     */
    public function editUser(User $user): View
    {
        $roles = $this->availableRoles();

        return view('admin.users-edit', compact('user', 'roles'));
    }

    /**
     * Perbarui data akun pengguna (password hanya diubah jika kolom password diisi).
     */
    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,'.$user->id],
            'role_id' => ['required', $this->allowedRoleRule()],
            'student_number' => ['nullable', 'string', 'max:50'],
            'class_group' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['required', 'boolean'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan, silakan pilih username lain.',
            'role_id.required' => 'Role wajib dipilih.',
            'role_id.exists' => 'Role yang dipilih tidak valid.',
            'password.min' => 'Password minimal harus 6 karakter.',
        ]);

        $user->loadMissing('role');
        if ($user->role && $user->role->name === 'Admin') {
            $totalAdmin = User::whereRelation('role', 'name', 'Admin')->count();
            if ($totalAdmin <= 1) {
                $adminRole = Role::where('name', 'Admin')->first();
                if ($adminRole && (int) $request->role_id !== (int) $adminRole->id) {
                    return back()->withErrors(['role_id' => 'Tidak dapat mengubah role karena user ini adalah satu-satunya Admin yang tersisa di sistem.'])->withInput();
                }

                if (! $request->boolean('is_active')) {
                    return back()->withErrors(['is_active' => 'Tidak dapat menonaktifkan satu-satunya Admin yang tersisa di sistem.'])->withInput();
                }
            }
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.users')->with('success', 'Data user '.$user->full_name.' berhasil diperbarui!');
    }

    /**
     * Tampilkan halaman konfirmasi hapus pengguna jika memenuhi syarat penghapusan.
     */
    public function deleteUser(User $user): View|RedirectResponse
    {
        if ($blockedRedirect = $this->ensureCanDeleteUser($user)) {
            return $blockedRedirect;
        }

        // Jika lolos validasi histori operasional, tampilkan halaman konfirmasi hapus
        return view('admin.users-delete', compact('user'));
    }

    /**
     * Hapus akun pengguna secara permanen setelah lolos validasi histori operasional.
     */
    public function destroyUser(User $user): RedirectResponse
    {
        if ($blockedRedirect = $this->ensureCanDeleteUser($user)) {
            return $blockedRedirect;
        }

        // Hapus akun pengguna secara permanen dari database setelah lolos validasi
        $fullName = $user->full_name;
        $user->delete();

        return redirect()->route('admin.users')->with('success', 'User '.$fullName.' berhasil dihapus secara permanen.');
    }

    /**
     * Aktifkan kembali akun Kasir yang dipilih secara massal.
     */
    public function activateCashiers(Request $request): RedirectResponse
    {
        return $this->toggleSelectedCashiersStatus($request, true);
    }

    /**
     * Nonaktifkan akun Kasir yang dipilih secara massal.
     */
    public function deactivateAllCashiers(Request $request): RedirectResponse
    {
        return $this->toggleSelectedCashiersStatus($request, false);
    }

    /**
     * Ubah status aktif/nonaktif satu akun pengguna dengan menjaga minimal satu Admin tetap aktif.
     */
    public function toggleUserStatus(User $user): RedirectResponse
    {
        // Cegah Admin menonaktifkan akunnya sendiri atau menonaktifkan satu-satunya Admin aktif tersisa
        if ($user->id === (auth()->id() ?? 0)) {
            return back(fallback: route('admin.users'))
                ->with('error', 'Anda tidak dapat mengubah status aktif akun Anda sendiri.');
        }

        $user->loadMissing('role');
        $nextActive = ! $user->is_active;

        if (! $nextActive && $user->role?->name === 'Admin') {
            $otherActiveAdminExists = User::whereRelation('role', 'name', 'Admin')
                ->where('id', '!=', $user->id)
                ->where('is_active', true)
                ->exists();

            if (! $otherActiveAdminExists) {
                return back(fallback: route('admin.users'))
                    ->with('error', 'Tidak dapat menonaktifkan satu-satunya Admin aktif yang tersisa di sistem.');
            }
        }

        // Ubah nilai is_active akun lalu kembali ke halaman sebelumnya dengan pesan status
        $user->update(['is_active' => $nextActive]);
        $statusLabel = $nextActive ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back(fallback: route('admin.users'))
            ->with('success', "Akun {$user->full_name} berhasil {$statusLabel}.");
    }

    /**
     * Hapus permanen akun Kasir terpilih yang belum memiliki histori transaksi, presensi, mutasi, atau EOD.
     */
    public function deleteAllCashiers(Request $request): RedirectResponse
    {
        $resolved = $this->resolveSelectedCashiers($request);
        if (isset($resolved['error'])) {
            return $resolved['error'];
        }

        // Tolak penghapusan massal jika ada kasir terpilih yang sudah memiliki histori operasional
        $cashierIds = $resolved['ids'];
        if (User::anyHasOperationalHistory($cashierIds)) {
            return redirect()->route('admin.users')->with(
                'error',
                'Sebagian kasir yang dipilih sudah memiliki histori transaksi, presensi, materai, mutasi, atau EOD sehingga tidak boleh dihapus permanen. Gunakan fitur "Nonaktifkan Kasir" agar histori audit tetap aman.'
            );
        }

        $count = count($cashierIds);
        User::whereIn('id', $cashierIds)->delete();

        return redirect()->route('admin.users')->with('success', "Berhasil menghapus {$count} akun Kasir terpilih secara permanen.");
    }

    private function toggleSelectedCashiersStatus(Request $request, bool $targetActive): RedirectResponse
    {
        $resolved = $this->resolveSelectedCashiers($request);
        if (isset($resolved['error'])) {
            return $resolved['error'];
        }

        $targetCashiers = User::whereIn('id', $resolved['ids'])
            ->where('is_active', ! $targetActive);

        $count = $targetCashiers->count();
        if ($count === 0) {
            $emptyMessage = $targetActive
                ? 'Tidak ada akun Kasir nonaktif yang perlu diaktifkan dari pilihan tersebut.'
                : 'Tidak ada akun Kasir aktif yang perlu dinonaktifkan dari pilihan tersebut.';

            return redirect()->route('admin.users')->with('error', $emptyMessage);
        }

        $targetCashiers->update(['is_active' => $targetActive]);

        $successMessage = $targetActive
            ? "Berhasil mengaktifkan kembali {$count} akun Kasir terpilih."
            : "Berhasil menonaktifkan {$count} akun Kasir terpilih. Histori transaksi dan presensi tetap tersimpan aman.";

        return redirect()->route('admin.users')->with('success', $successMessage);
    }

    /**
     * @return Collection<int, Role>
     */
    private function availableRoles(): Collection
    {
        return Role::whereIn('name', self::ALLOWED_ROLES)
            ->orderBy('id')
            ->get();
    }

    private function allowedRoleRule(): Exists
    {
        return Rule::exists('roles', 'id')->whereIn('name', self::ALLOWED_ROLES);
    }

    private static function extractNisPrefix(?string $studentNumber): ?string
    {
        $trimmed = trim((string) $studentNumber);

        return strlen($trimmed) >= 3 ? substr($trimmed, 0, 3) : null;
    }

    /**
     * Memvalidasi daftar ID kasir terpilih untuk aksi massal nonaktif/hapus.
     *
     * @return array{ids?: array<int, int>, error?: RedirectResponse}
     */
    private function resolveSelectedCashiers(Request $request): array
    {
        $kasirRole = Role::where('name', 'Kasir')->first();
        if (! $kasirRole) {
            return ['error' => redirect()->route('admin.users')->with('error', 'Role Kasir tidak ditemukan di sistem.')];
        }

        $rawIds = $request->input('user_ids');
        if (! is_array($rawIds) || $rawIds === []) {
            return ['error' => redirect()->route('admin.users')->with('error', 'Pilih minimal satu akun Kasir terlebih dahulu.')];
        }

        $selectedIds = [];
        foreach ($rawIds as $rawId) {
            if (is_bool($rawId) || (! is_int($rawId) && ! (is_string($rawId) && ctype_digit($rawId)))) {
                return ['error' => redirect()->route('admin.users')->with('error', 'Pilihan akun Kasir tidak valid.')];
            }

            $intId = (int) $rawId;
            if ($intId <= 0) {
                return ['error' => redirect()->route('admin.users')->with('error', 'Pilihan akun Kasir tidak valid.')];
            }

            $selectedIds[$intId] = $intId;
        }
        $selectedIds = array_values($selectedIds);

        $resolvedIds = User::where('role_id', $kasirRole->id)
            ->where('id', '!=', auth()->id() ?? 0)
            ->whereIn('id', $selectedIds)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (count($resolvedIds) !== count($selectedIds)) {
            return ['error' => redirect()->route('admin.users')->with('error', 'Sebagian akun yang dipilih tidak valid atau bukan akun Kasir.')];
        }

        return ['ids' => $resolvedIds];
    }

    private function ensureCanDeleteUser(User $user): ?RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri demi keamanan sistem.');
        }

        $user->loadMissing('role');
        if ($user->role && $user->role->name === 'Admin') {
            $totalAdmin = User::whereRelation('role', 'name', 'Admin')->count();
            if ($totalAdmin <= 1) {
                return redirect()->route('admin.users')->with('error', 'Tidak dapat menghapus user ini karena merupakan satu-satunya Admin yang tersisa di sistem.');
            }
        }

        if ($user->hasOperationalHistory()) {
            return redirect()->route('admin.users')->with(
                'error',
                'User '.$user->full_name.' sudah memiliki histori transaksi, presensi, atau laporan sehingga tidak boleh dihapus permanen. Ubah status akun ke Nonaktif agar data audit tetap aman.'
            );
        }

        return null;
    }
}

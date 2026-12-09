<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;

/**
 * Service untuk mengimpor akun Kasir secara massal dari file Excel/CSV beserta deteksi header & pembersihan baris.
 */
class UserImportService
{
    private const CORRUPTED_TOKENS = [
        '#ref!', '#n/a', '#value!', '#name?', 'nan', '-', 'null', 'undefined', 'belum', 'sudah', 'abstain',
    ];

    private const EXACT_SKIP_KEYWORDS = [
        'nama', 'nama siswa', 'nama lengkap', 'nis', 'nisn', 'no', 'nomor',
        'no.', 'no urut', 'nomor urut', 'l/p', 'jk', 'jenis kelamin',
    ];

    private const PREFIX_SKIP_KEYWORDS = [
        'mengetahui', 'wali kelas', 'wali', 'guru', 'wakasek', 'kurikulum', 'kepala sekolah', 'rekapitulasi',
        'keterangan', 'daftar hadir', 'tahun pelajaran', 'tahun ajaran', 'bulan',
        'jumlah', 'total', 'catatan', 'gaya belajar',
        'yayasan', 'smk', 'smk wikrama', 'jl.', 'jalan', 'telp', 'email', 'website', 'http', 'www', 'rombel', 'kelas',
    ];

    /**
     * Memproses file spreadsheet (.xlsx / .csv) untuk membuat atau memperbarui akun Kasir.
     *
     * @return array{ok: bool, error?: string, created?: int, updated?: int, skipped?: int, message?: string}
     */
    public function importFromSpreadsheet(UploadedFile $file, ?string $fallbackPassword = null): array
    {
        // Baca seluruh baris dari file Excel/CSV yang diunggah
        $rows = $this->readSpreadsheetRows($file);

        if (empty($rows)) {
            return [
                'ok' => false,
                'error' => 'File Excel kosong atau tidak dapat dibaca.',
            ];
        }

        $kasirRole = Role::firstOrCreate(
            ['name' => 'Kasir'],
            ['description' => 'Siswa / Kasir BNI']
        );

        // Deteksi posisi baris header awal, pemetaan kolom, dan judul kelas jika ada
        ['startIndex' => $startIndex, 'colMap' => $colMap, 'detectedClassTitle' => $detectedClassFromTitle] = $this->resolveInitialLayout($rows);

        $createdCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use (
            $rows,
            $startIndex,
            $colMap,
            $detectedClassFromTitle,
            $fallbackPassword,
            $kasirRole,
            &$createdCount,
            &$updatedCount,
            &$skippedCount
        ): void {
            $totalRows = count($rows);
            $activeClassTitle = $detectedClassFromTitle;

            for ($i = $startIndex; $i < $totalRows; $i++) {
                $row = $rows[$i];

                // Cek apakah baris ini merupakan header tabel baru (skenario multi-table dalam 1 file)
                $dynamicMap = $this->detectHeaderMap($row);
                if ($dynamicMap !== null && ($dynamicMap['name'] !== null || $dynamicMap['nis'] !== null)) {
                    $colMap = $dynamicMap;

                    continue;
                }

                // Cek apakah ada penanda kelas/rombel baru pada judul tabel (hindari Wali Kelas)
                $activeClassTitle = $this->detectSectionClassTitle($row, $activeClassTitle);

                $parsed = $this->parseStudentRow($row, $colMap, $activeClassTitle);
                if ($parsed === null) {
                    continue;
                }

                $username = $this->resolveUsername($parsed['username'], $parsed['nis'], $parsed['fullName']);
                if ($username === '') {
                    $skippedCount++;

                    continue;
                }

                $passwordToUse = $this->resolvePassword($parsed['password'], $parsed['nis'], $fallbackPassword, $username);

                // Jika username sudah terdaftar, perbarui data akun; jika belum, buat akun Kasir baru
                $existing = User::where('username', $username)->first();
                if ($existing) {
                    $updateData = [
                        'full_name' => $parsed['fullName'],
                        'role_id' => $kasirRole->id,
                        'is_active' => true,
                    ];
                    if ($parsed['nis'] !== null && $parsed['nis'] !== '') {
                        $updateData['student_number'] = $parsed['nis'];
                    }
                    if ($parsed['class'] !== null && $parsed['class'] !== '') {
                        $updateData['class_group'] = $parsed['class'];
                    }
                    if ($parsed['password'] !== '') {
                        $updateData['password'] = $parsed['password'];
                    }
                    $existing->update($updateData);
                    $updatedCount++;
                } else {
                    User::create([
                        'full_name' => $parsed['fullName'],
                        'username' => $username,
                        'student_number' => $parsed['nis'],
                        'class_group' => $parsed['class'],
                        'password' => $passwordToUse,
                        'role_id' => $kasirRole->id,
                        'is_active' => true,
                    ]);
                    $createdCount++;
                }
            }
        });

        $totalProcessed = $createdCount + $updatedCount;
        if ($totalProcessed === 0) {
            return [
                'ok' => false,
                'error' => 'Tidak ada data siswa yang valid untuk diimpor.',
            ];
        }

        $message = "Import berhasil! {$createdCount} siswa baru berhasil ditambahkan sebagai Kasir";
        if ($updatedCount > 0) {
            $message .= ", {$updatedCount} data siswa diperbarui";
        }
        if ($skippedCount > 0) {
            $message .= ", {$skippedCount} baris dilewati";
        }
        $message .= '.';

        return [
            'ok' => true,
            'created' => $createdCount,
            'updated' => $updatedCount,
            'skipped' => $skippedCount,
            'message' => $message,
        ];
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{startIndex: int, colMap: array<string, ?int>, detectedClassTitle: ?string}
     */
    private function resolveInitialLayout(array $rows): array
    {
        $headerRowIndex = null;
        $colMap = [
            'name' => null,
            'nis' => null,
            'class' => null,
            'jurusan' => null,
            'grade' => null,
            'username' => null,
            'password' => null,
        ];
        $detectedClassFromTitle = null;

        $maxScan = min(15, count($rows));
        for ($r = 0; $r < $maxScan; $r++) {
            $parsedMap = $this->detectHeaderMap($rows[$r]);
            if ($parsedMap !== null && ($parsedMap['name'] !== null || $parsedMap['nis'] !== null)) {
                $headerRowIndex = $r;
                $colMap = $parsedMap;
                break;
            }

            $rowCombinedText = implode(' ', $rows[$r]);
            if ($detectedClassFromTitle === null && preg_match('/(?:rombel|kelas)\s*[:\s-]?\s*([A-Za-z0-9\-\.\/]+(?:\s+(?!tahun|semester|tp|ta)[A-Za-z0-9\-\.\/]+)*)/i', $rowCombinedText, $m)) {
                $cand = trim($m[1]);
                if (! in_array(strtolower($cand), ['campuran', 'mpls', 'matrikulasi', '#ref!', 'nan'], true)) {
                    $detectedClassFromTitle = $cand;
                }
            }
        }

        if ($headerRowIndex !== null) {
            return [
                'startIndex' => $headerRowIndex + 1,
                'colMap' => $colMap,
                'detectedClassTitle' => $detectedClassFromTitle,
            ];
        }

        $firstRow = $rows[0];
        $isCol0Numeric = isset($firstRow[0]) && is_numeric(trim((string) $firstRow[0]));
        $isCol1Numeric = isset($firstRow[1]) && is_numeric(trim((string) $firstRow[1]));

        $fallbackMap = $isCol0Numeric && $isCol1Numeric && isset($firstRow[2])
            ? [
                'name' => 2,
                'nis' => 1,
                'class' => 3,
                'jurusan' => null,
                'grade' => null,
                'username' => null,
                'password' => null,
            ]
            : [
                'name' => 0,
                'nis' => 1,
                'class' => 2,
                'jurusan' => null,
                'grade' => null,
                'username' => 3,
                'password' => 4,
            ];

        return [
            'startIndex' => 0,
            'colMap' => $fallbackMap,
            'detectedClassTitle' => $detectedClassFromTitle,
        ];
    }

    /**
     * @param  array<int, mixed>  $row
     * @return ?array<string, ?int>
     */
    private function detectHeaderMap(array $row): ?array
    {
        $map = [
            'name' => null,
            'nis' => null,
            'class' => null,
            'jurusan' => null,
            'grade' => null,
            'username' => null,
            'password' => null,
        ];
        $hasExplicitNis = false;

        foreach ($row as $idx => $cell) {
            $norm = strtolower(trim((string) $cell));
            if ($norm === '') {
                continue;
            }

            if (in_array($norm, ['nama', 'nama siswa', 'nama lengkap', 'full_name', 'name', 'student_name', 'nama peserta didik'], true)) {
                $map['name'] = $idx;
            } elseif (in_array($norm, ['nis', 'no induk', 'nomor induk', 'nipd', 'nis/nisn'], true)) {
                $map['nis'] = $idx;
                $hasExplicitNis = true;
            } elseif (! $hasExplicitNis && in_array($norm, ['nisn', 'student_number', 'no_induk'], true)) {
                $map['nis'] = $idx;
            } elseif (in_array($norm, ['rombel reguler', 'rombel', 'class_group', 'kelas / rombel', 'rombongan belajar'], true)) {
                $map['class'] = $idx;
            } elseif (in_array($norm, ['kelas', 'tingkat', 'class'], true)) {
                $map['grade'] = $idx;
                if ($map['class'] === null) {
                    $map['class'] = $idx;
                }
            } elseif (in_array($norm, ['program keahlian', 'kompetensi keahlian', 'jurusan'], true)) {
                $map['jurusan'] = $idx;
            } elseif (in_array($norm, ['username', 'user', 'id login', 'id_login'], true)) {
                $map['username'] = $idx;
            } elseif (in_array($norm, ['password', 'pass', 'kata sandi', 'kata_sandi'], true)) {
                $map['password'] = $idx;
            }
        }

        if ($map['name'] !== null || $map['nis'] !== null) {
            if ($map['name'] === null && $map['nis'] === 1 && isset($row[2])) {
                $map['name'] = 2;
            }
            if ($map['nis'] === null && $map['name'] === 2 && isset($row[1])) {
                $map['nis'] = 1;
            }

            return $map;
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function detectSectionClassTitle(array $row, ?string $currentTitle): ?string
    {
        $rowCombinedText = implode(' ', $row);
        if (
            ! preg_match('/wali\s*kelas/i', $rowCombinedText)
            && preg_match('/(?:rombel|(?<!wali\s)kelas)\s*[:\s-]?\s*([A-Za-z0-9\-\.\/]+(?:\s+(?!tahun|semester|tp|ta|guru|s\.pd|s\.m|m\.pd)[A-Za-z0-9\-\.\/]+)*)/i', $rowCombinedText, $m)
        ) {
            $cand = ltrim(trim($m[1]), ": \t\n\r\0\x0B");
            if (! in_array(strtolower($cand), ['campuran', 'mpls', 'matrikulasi', '#ref!', 'nan'], true)) {
                return $cand;
            }
        }

        return $currentTitle;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, ?int>  $colMap
     * @return ?array{fullName: string, nis: ?string, class: ?string, username: string, password: string}
     */
    private function parseStudentRow(array $row, array $colMap, ?string $activeClassTitle): ?array
    {
        $fullName = isset($colMap['name'], $row[$colMap['name']]) ? trim((string) $row[$colMap['name']]) : '';

        if ($fullName === '' || is_numeric($fullName)) {
            return null;
        }

        if (str_starts_with($fullName, ':') || str_starts_with($fullName, '-') || str_starts_with($fullName, '.')) {
            return null;
        }

        $lowerName = strtolower($fullName);

        if (preg_match('/(?:@|www\.|\.sch\.id|\.com|telp\.|0251-)/i', $lowerName)) {
            return null;
        }

        if (in_array($lowerName, self::CORRUPTED_TOKENS, true)) {
            return null;
        }

        if (in_array($lowerName, ['l', 'p', 'laki-laki', 'perempuan', 'pria', 'wanita'], true)) {
            if (isset($row[2]) && ! in_array(strtolower(trim((string) $row[2])), ['l', 'p', 'laki-laki', 'perempuan'], true) && ! is_numeric(trim((string) $row[2]))) {
                $fullName = trim((string) $row[2]);
                $lowerName = strtolower($fullName);
            } else {
                return null;
            }
        }

        if (in_array($lowerName, self::EXACT_SKIP_KEYWORDS, true)) {
            return null;
        }

        foreach (self::PREFIX_SKIP_KEYWORDS as $prefix) {
            if (str_starts_with($lowerName, $prefix)) {
                return null;
            }
        }

        if (preg_match('/^(?:nunuk mujiana|irma rohima|siti syarifah|zulfa tri astuti|komalasari|wakasek|guru mata pelajaran)/i', $lowerName)) {
            return null;
        }

        $nis = isset($colMap['nis'], $row[$colMap['nis']]) ? trim((string) $row[$colMap['nis']]) : null;
        if ($nis !== null) {
            $lowerNis = strtolower($nis);
            if (in_array($lowerNis, self::CORRUPTED_TOKENS, true) || ! is_numeric(preg_replace('/[^0-9]/', '', $nis))) {
                $nis = null;
            }
        }

        $class = isset($colMap['class'], $row[$colMap['class']]) ? trim((string) $row[$colMap['class']]) : null;
        if ($class !== null && in_array(strtolower($class), self::CORRUPTED_TOKENS, true)) {
            $class = null;
        }

        if ($class === null || $class === '') {
            $grade = isset($colMap['grade'], $row[$colMap['grade']]) ? trim((string) $row[$colMap['grade']]) : '';
            $jurusan = isset($colMap['jurusan'], $row[$colMap['jurusan']]) ? trim((string) $row[$colMap['jurusan']]) : '';
            if ($grade !== '' && ! in_array(strtolower($grade), self::CORRUPTED_TOKENS, true)) {
                $class = $grade.($jurusan !== '' && ! in_array(strtolower($jurusan), self::CORRUPTED_TOKENS, true) ? ' '.$jurusan : '');
            } elseif ($jurusan !== '' && ! in_array(strtolower($jurusan), self::CORRUPTED_TOKENS, true)) {
                $class = $jurusan;
            }
        }

        if (($class === null || $class === '') && $activeClassTitle !== null) {
            $class = $activeClassTitle;
        }

        return [
            'fullName' => $fullName,
            'nis' => $nis,
            'class' => $class,
            'username' => isset($colMap['username'], $row[$colMap['username']]) ? trim((string) $row[$colMap['username']]) : '',
            'password' => isset($colMap['password'], $row[$colMap['password']]) ? trim((string) $row[$colMap['password']]) : '',
        ];
    }

    private function resolveUsername(string $userSpecified, ?string $nis, string $fullName): string
    {
        if ($userSpecified !== '') {
            return $userSpecified;
        }

        if ($nis !== null && $nis !== '') {
            return $nis;
        }

        return strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $fullName));
    }

    /**
     * Membaca file spreadsheet (.xlsx atau .csv) menjadi array baris data menggunakan PhpSpreadsheet.
     *
     * @return array<int, array<int, string>>
     */
    private function readSpreadsheetRows(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if (! $path || ! is_file($path) || filesize($path) === 0) {
            return [];
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $isXlsx = $ext === 'xlsx'
            || (! in_array($ext, ['csv', 'txt'], true) && @file_get_contents($path, false, null, 0, 4) === "PK\x03\x04");

        $reader = $isXlsx
            ? IOFactory::createReader(IOFactory::READER_XLSX)->setReadDataOnly(true)
            : IOFactory::createReader(IOFactory::READER_CSV);

        if ($reader instanceof Csv) {
            $reader->setDelimiter($this->detectCsvDelimiter($path));
        }

        $spreadsheet = $reader->load($path);
        $rows = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $title = trim($sheet->getTitle());
            if ($isXlsx && $title !== '') {
                $rows[] = ['Rombel', ': '.$title];
            }

            foreach ($sheet->toArray(null, false, false, false) as $rawRow) {
                $trimmed = array_map(static fn ($val): string => trim((string) ($val ?? '')), $rawRow);
                if (implode('', $trimmed) !== '') {
                    $rows[] = $trimmed;
                }
            }
        }

        $spreadsheet->disconnectWorksheets();

        return $rows;
    }

    private function detectCsvDelimiter(string $path): string
    {
        $handle = fopen($path, 'rb');
        $firstLine = $handle ? (string) fgets($handle) : '';
        if ($handle) {
            fclose($handle);
        }

        $best = ',';
        $max = 0;
        foreach ([';', ',', "\t"] as $candidate) {
            $count = substr_count($firstLine, $candidate);
            if ($count > $max) {
                $max = $count;
                $best = $candidate;
            }
        }

        return $best;
    }

    private function resolvePassword(string $passSpecified, ?string $nis, ?string $fallbackPassword, string $username): string
    {
        if ($passSpecified !== '') {
            return $passSpecified;
        }

        if ($nis !== null && $nis !== '') {
            return $nis;
        }

        if ($fallbackPassword !== null) {
            return $fallbackPassword;
        }

        return $username;
    }
}

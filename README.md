# SIAP46 — Sistem Informasi Agen BNI 46 & Mini Bank Sekolah

**SIAP46** adalah aplikasi web operasional loket **Mitra Agen BNI 46 & Teaching Factory** sekolah (kasir siswa, verifikasi guru pembimbing, serta pelaporan keuangan dan audit stok materai).

## Fitur Utama

- **Portal Publik (`/`)**: Informasi layanan Agen46, daftar tarif admin real-time dari database, serta kalkulator simulasi biaya transaksi (termasuk layanan **Bayar SPP** dan **Materai**).
- **Workspace Kasir (`/kasir`)**:
  - **Buka Loket & Presensi Shift**: Pencatatan saldo awal BNI/kas laci dan jam masuk–pulang kasir (*shift gate*).
  - **POS Transaksi**: Tarif biaya admin dan harga jual materai mengikuti pengaturan Admin, prefix otomatis VA SPP (`98844565`), *autocomplete* nasabah default, kalkulator kembalian cepat, serta **Struk PDF 80mm**.
  - **Saldo Live & Mutasi Modal**: Pemantauan sisa saldo BNI dan estimasi kas laci secara *real-time*, guard penolakan transaksi jika saldo BNI tidak mencukupi, serta pencatatan mutasi modal tengah hari.
  - **Tutup Buku Harian (EOD)**: Perbandingan angka sistem vs fisik aktual beserta penguncian otomatis setelah diverifikasi Guru.
- **Panel Admin & Guru Pembimbing (`/admin`)**:
  - **Dashboard Analitik**: Ringkasan transaksi, laba bersih harian, stok materai, kuota kasir hadir dinamis, grafik tren 14 hari, dan layanan terlaris.
  - **Laporan & Ekspor**: Laporan Transaksi, **Laporan Keuangan & Mutasi Modal**, **Audit Stok Materai**, Rekap Presensi, dan Rekap EOD lengkap dengan ekspor **Excel (`.xlsx`)** dan **PDF**.
  - **Master Data & Keamanan**: Manajemen Layanan & Tarif, Kelola Nasabah tersimpan, Kelola User (Admin, Guru, Kasir, impor Excel/CSV siswa, serta aksi aman **Nonaktifkan Semua Kasir** tanpa menghapus histori audit), dan Ganti Password.

## Kebutuhan Sistem

- **PHP**: `^8.3` (teruji pada PHP 8.5)
- **Composer**
- **Node.js & npm** (Vite + Tailwind CSS v4)
- **Database**: MySQL / MariaDB / SQLite

## Instalasi & Menjalankan Secara Lokal

1. **Install dependensi PHP & Node.js**:
   ```bash
   composer install
   npm install
   ```

2. **Konfigurasi environment**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi database (`DB_CONNECTION`, `DB_DATABASE`, dll.) dan `APP_TIMEZONE=Asia/Jakarta` di file `.env`.

3. **Migrasi database & seeder**:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   *(Opsional)* Membuat akun Admin baru secara interaktif:
   ```bash
   php artisan make:admin
   ```

4. **Build aset frontend & jalankan server**:
   ```bash
   npm run build
   composer run dev
   ```
   Untuk produksi, cukup jalankan `npm run build` dan serve `public/`.

## Role Pengguna

| Role | Akses Utama |
| --- | --- |
| **Admin** | Akses penuh `/admin` dan `/kasir`, termasuk pengelolaan akun `Admin` dan seluruh laporan. |
| **Guru** | Akses penuh dashboard pembimbing `/admin` (verifikasi EOD, keuangan, audit materai, layanan, nasabah, presensi, dan kelola siswa Kasir). |
| **Kasir** | Akses `/kasir` (buka loket, presensi shift, POS transaksi, unduh struk PDF, mutasi modal, restock materai, dan submit EOD). |

## Pengujian & Pemeriksaan Kualitas Kode

```bash
php artisan test --compact
php vendor/bin/pint --dirty --format agent
npm run build
```

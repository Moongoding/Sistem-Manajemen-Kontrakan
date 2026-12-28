# Sistem Manajemen Kontrakan

Aplikasi manajemen rumah sewa kamar (kontrakan) untuk **pemilik** dan **penyewa** dengan alur pembayaran manual: penyewa mentransfer lalu mengunggah bukti, pemilik memverifikasi, masa sewa diperpanjang otomatis, dan kamar yang telat lebih dari 14 hari dilepas otomatis beserta log audit.

Dokumentasi lengkap beserta diagram ER, alur bisnis, dan galeri antarmuka tersedia di **[`docs/index.html`](docs/index.html)** (dapat dibuka langsung di browser tanpa server).

## Teknologi

- **Backend:** Laravel 11 (PHP 8.2+), MySQL 8, Inertia.js v2
- **Frontend:** Vue 3, Tailwind CSS 3, Lucide Icons, Vite 6
- **Database:** MySQL (development: `kontrakan`, testing: `kontrakan_testing`)
- **Tanpa payment gateway** — verifikasi bukti transfer manual oleh pemilik

## Fitur Utama

### Pemilik (`role: pemilik`)

- Dashboard statistik: total kamar, terisi, kosong, menunggu verifikasi, jatuh tempo H-7, terlambat, mapping penyewa.
- Grid kamar dengan status hunian dan sisa hari jatuh tempo.
- Daftar transaksi + filter status (pending/approved/rejected) + pencarian invoice, penyewa, atau kamar.
- Pratinjau bukti transfer (gambar dalam modal, PDF di tab baru) melalui route terautentikasi.
- **Approve** pembayaran: kamar menjadi `terisi`, periode sewa dihitung ulang dari tanggal persetujuan, jatuh tempo diperbarui.
- **Reject** pembayaran dengan alasan wajib (5–500 karakter) yang tampil di riwayat penyewa.
- Halaman Jatuh Tempo: peringatan H-7, kamar terlambat, kandidat auto-release, sisa masa tenggang.
- CRUD periode sewa (1–12 bulan, durasi unik), kamar (fasilitas JSON + status), dan matriks harga kamar × periode.
- Mapping penyewa ke kamar dengan validasi ketat + log auto-release.

### Penyewa (`role: penyewa`)

- Dashboard pribadi: kamar, periode aktif, sisa hari, jatuh tempo, peringatan H-7/terlambat, daftar kamar tersedia beserta harga per periode.
- Form pembayaran: pilih periode, nominal otomatis dari `room_prices`, unggah bukti `jpg/jpeg/png/pdf` maks. 2 MB dengan pratinjau.
- Riwayat transaksi pribadi: invoice, periode, nominal, status, bukti, dan alasan penolakan.
- Registrasi mandiri selalu membuat akun penyewa; ubah profil dan kata sandi.

## Aturan Bisnis Penting

- **Mapping** disimpan tunggal di `users.room_id` (nullable, unik, `nullOnDelete`). Kamar `terisi` baru terjadi setelah pembayaran pertama disetujui.
- **Perhitungan masa sewa** (`TenancyService::nextPeriod`): jika tanggal berakhir transaksi `approved` terakhir ≥ hari ini maka periode baru mulai H+1; jika sudah lewat/belum ada maka mulai hari ini. Tanggal selesai = mulai + durasi bulan (tanpa overflow) − 1 hari (inklusif).
- **Auto-release** (`rooms:auto-release`): kamar yang jatuh tempo lebih dari 14 hari tanpa pembayaran `approved` dikosongkan, penyewa dilepas, dan dicatat di `room_release_logs`. Berjalan harian pukul 00:10 di `routes/console.php`. Mendukung `--dry-run`.
- **Akses bukti**: pemilik dapat melihat semua; penyewa hanya bukti miliknya (selain itu 403). File disimpan di `storage/app/public/payment-proofs` dan hanya disajikan lewat route terautentikasi.
- **RBAC**: middleware `role:pemilik` / `role:penyewa`; pelanggaran menghasilkan halaman error 403.

## Instalasi Lokal

Prasyarat: PHP ≥ 8.2 (`gd`, `intl`, `pdo_mysql`, `fileinfo`), Composer, Node.js ≥ 18, MySQL 8.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database di `.env` (`DB_DATABASE=kontrakan`, `DB_USERNAME=root`, `DB_PASSWORD=`). Lalu:

```bash
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS kontrakan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate:fresh --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

### Penjadwal & auto-release manual

```bash
php artisan schedule:list
php artisan schedule:work              # jalankan scheduler saat development
php artisan rooms:auto-release --dry-run   # tampilkan kandidat tanpa mengubah data
php artisan rooms:auto-release             # eksekusi pelepasan
```

Data seeder menyiapkan kamar **A-05 (Agus Setiawan)** yang terlambat 20 hari sebagai kandidat auto-release. Jalankan `php artisan migrate:fresh --seed` untuk mengembalikan kondisi awal demo.

### Pengujian

Test memakai MySQL (bukan SQLite). Buat database `kontrakan_testing` terlebih dahulu:

```bash
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS kontrakan_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan test
```

Cakupan: autentikasi & profil, RBAC/403, pengajuan & validasi bukti, approve/reject & perhitungan periode, kontrol akses bukti, auto-release (batas H+14/H+15, idempotensi, `--dry-run`, penjadwal), master data, dan mapping. Total **71 test / 688 assertion**.

## Akun Demo

Semua akun memakai kata sandi: `password`

| Peran | Nama | Email | Kamar | Catatan |
| --- | --- | --- | --- | --- |
| Pemilik | Budi Santoso | `pemilik@kontrakan.test` | — | Admin |
| Penyewa | Andi Pratama | `penyewa@kontrakan.test` | A-01 | Jatuh tempo H-5 |
| Penyewa | Siti Rahmawati | `siti@kontrakan.test` | A-02 | Perpanjangan pending (PDF) |
| Penyewa | Rudi Hartono | `rudi@kontrakan.test` | A-03 | Jatuh tempo H-2, pending (PNG) |
| Penyewa | Dewi Lestari | `dewi@kontrakan.test` | A-04 | Terlambat 5 hari, pending |
| Penyewa | Agus Setiawan | `agus@kontrakan.test` | A-05 | Terlambat 20 hari, kandidat auto-release |
| Penyewa | Nabila Putri | `nabila@kontrakan.test` | B-01 | Jatuh tempo H-7 |
| Penyewa | Bayu Nugroho | `bayu@kontrakan.test` | — | Belum ter-mapping |

Data seeder: 10 kamar (6 terisi, 4 kosong), 4 periode sewa, 40 harga, 12 transaksi (3 pending, 7 approved, 2 rejected), serta 12 file bukti transfer contoh (11 PNG + 1 PDF).

## Struktur Utama

```
app/
├─ Console/Commands/AutoReleaseRooms.php
├─ Exceptions/TenancyException.php
├─ Http/{Controllers,Middleware,Requests,Resources}/
├─ Models/{User,Room,RentalPeriod,RoomPrice,Transaction,RoomReleaseLog}.php
└─ Services/{TenancyService,AutoReleaseService}.php
database/{migrations,factories,seeders}/
resources/js/{Pages,Components,Layouts,lib}/ + app.js
routes/{web.php,console.php}
tests/Feature/{Auth,Rbac,Transaction,AutoRelease,MasterData}Test.php
docs/{index.html,assets/*.svg}
```

# BookingFutsal — Sistem Informasi Pemesanan dan Pengelolaan Lapangan Futsal

**Identitas Pembuat:**
- **Nama:** Muhammad Zhafran Fathoni
- **NIM:** 231011401585
- **Kelas:** 07TPLP022
- **Project:** BookingFutsal
- **Framework:** Laravel 13 / PHP 8.4 / MySQL / Bootstrap 5 / Blade

---

## Deskripsi Aplikasi

**BookingFutsal** adalah aplikasi berbasis web (Laravel 13) yang dirancang untuk mengelola pemesanan lapangan futsal secara online serta mendukung operasional staf secara komprehensif. Aplikasi ini memiliki tiga hak akses (role) utama:
1. **Pelanggan (Customer):** Dapat melihat daftar lapangan, mengecek ketersediaan jadwal secara real-time, memesan lapangan, mengajukan pembayaran (DP atau penuh) melalui transfer bank dengan unggah bukti transfer privat maupun memilih Bayar di Tempat, melihat status pesanan, serta mengajukan pembatalan booking.
2. **Admin:** Memiliki hak akses penuh untuk mengelola dashboard operasional, manajemen booking (konfirmasi jadwal, tolak pesanan, setujui/tolak pembatalan), manajemen pembayaran (verifikasi transfer bank, tolak bukti transfer, konfirmasi bayar tunai), pencatatan pembayaran tunai kasir, riwayat transaksi, serta laporan operasional (laporan booking, pembayaran, dan laporan pendapatan terverifikasi).
3. **Kasir (Cashier):** Mengelola operasional harian kasir seperti pencatatan pembayaran tunai walk-in/di tempat, konfirmasi pembayaran kasir, verifikasi/penolakan transfer, jadwal lapangan harian, riwayat transaksi, dan laporan operasional.

---

## Langkah Instalasi & Seeding Database

Pastikan komputer/server Anda telah terpasang **PHP 8.4+**, **Composer**, **Node.js & npm**, serta **MySQL**.

1. **Clone atau Buka Direktori Project:**
   ```bash
   cd BookingFutsal
   ```

2. **Install Dependensi PHP (Composer):**
   ```bash
   composer install
   ```

3. **Install Dependensi Frontend (Node.js):**
   ```bash
   npm install
   ```

4. **Konfigurasi Environment (`.env`):**
   Salin file konfigurasi contoh dan buat key aplikasi:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database MySQL serta kredensial demo staf pada file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=booking_futsal
   DB_USERNAME=root
   DB_PASSWORD=

   # Konfigurasi Akun Demo Admin & Kasir
   ADMIN_USERNAME="admin"
   ADMIN_PASSWORD="admin123"
   CASHIER_USERNAME="kasir"
   CASHIER_PASSWORD="kasir123"
   ```
   *(Catatan: Rekening bank transfer merupakan data master dinamis yang dikelola langsung oleh Admin atau Kasir melalui aplikasi sehingga tidak memerlukan seeder atau konfigurasi `.env` khusus).*

5. **Jalankan Migrasi dan Seeder:**
   Untuk membangun database dari kosong beserta data awal (pengaturan aplikasi, data Lapangan A & B, serta akun Admin & Kasir), jalankan:
   ```bash
   php artisan migrate --seed
   ```

6. **Jalankan Server Pengembangan:**
   ```bash
   php artisan serve
   ```

---

## Akun Login Contoh (Credentials)

Berikut adalah contoh akun demo untuk masing-masing role:

### 1. Pelanggan (Customer)
- **Username:** `Jamal`
- **Password:** `12345678`

### 2. Admin
- **Username:** `admin` (atau sesuai `ADMIN_USERNAME` di `.env`)
- **Password:** `admin123` (atau sesuai `ADMIN_PASSWORD` di `.env`)

### 3. Kasir (Cashier)
- **Username:** `kasir` (atau sesuai `CASHIER_USERNAME` di `.env`)
- **Password:** `kasir123` (atau sesuai `CASHIER_PASSWORD` di `.env`)

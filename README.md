<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

> **Butuh bantuan atau informasi?** Kirim DM Instagram ke [@voidbriella](https://www.instagram.com/voidbriella/).

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Tutorial Menggunakan AmpuCoffe

Panduan ini menjelaskan persiapan, instalasi, menjalankan aplikasi, dan alur penggunaan pelanggan serta admin dari awal. Perintah terminal di bawah dapat dijalankan melalui PowerShell, Terminal Windows, macOS, atau Linux; sesuaikan cara membuka terminal sesuai sistem operasi.

### 1. Siapkan perangkat

Pasang perangkat lunak berikut:

- PHP 8.2 atau lebih baru dengan ekstensi Laravel yang diperlukan.
- Composer.
- Node.js dan npm.
- MySQL.
- Git, jika mengambil proyek menggunakan `git clone`.

Di Windows, lingkungan seperti [Laragon](https://laragon.org/) atau [XAMPP](https://www.apachefriends.org/) dapat membantu menyediakan PHP dan MySQL. Pastikan versi PHP yang dipakai terminal sesuai persyaratan. Periksa instalasi dengan:

```bash
php -v
composer --version
node -v
npm -v
mysql --version
```

### 2. Dapatkan dan buka proyek

Jika menggunakan Git:

```bash
git clone https://github.com/briellaYourBae/projectAmpuCoffe.git
cd projectAmpuCoffe
```

Jika sudah memiliki folder proyek, buka terminal di folder tersebut—folder yang berisi `artisan` dan `composer.json`.

### 3. Buat database dan atur aplikasi

1. Jalankan layanan MySQL, lalu buat database kosong bernama `db_ampucoffe`. Anda dapat menjalankan perintah SQL ini dari MySQL atau tab SQL di phpMyAdmin:

   ```sql
   CREATE DATABASE db_ampucoffe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Buat file konfigurasi lokal `.env`:

   **PowerShell:**

   ```powershell
   Copy-Item .env.example .env
   ```

   **macOS/Linux:**

   ```bash
   cp .env.example .env
   ```

3. Buka `.env` dengan editor teks. Sesuaikan koneksi database agar cocok dengan MySQL di perangkat Anda:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_ampucoffe
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Isi `DB_USERNAME` dan `DB_PASSWORD` sesuai akun MySQL Anda. Contoh di atas hanya cocok jika MySQL lokal menggunakan akun `root` tanpa kata sandi.

4. Instal dependensi, buat kunci aplikasi, jalankan migrasi database, dan build aset:

   ```bash
   composer setup
   ```

   Tunggu hingga perintah selesai. Jika gagal karena database tidak dapat diakses, pastikan layanan MySQL aktif dan pengaturan `.env` benar, lalu jalankan kembali:

   ```bash
   php artisan migrate
   php artisan storage:link
   npm install
   npm run build
   ```

5. Tambahkan peran akun dan data menu contoh:

   ```bash
   php artisan db:seed
   ```

   Seeder menyiapkan peran Admin, Kasir, dan Customer, kategori, serta produk contoh. Seeder tidak menghapus menu yang sudah ada; produk contoh yang belum tersedia akan ditambahkan.

### 4. Siapkan QRIS dan jalankan situs

Checkout online memerlukan gambar QRIS yang benar-benar dapat digunakan untuk menerima pembayaran. Secara bawaan, aplikasi mencari file `public/images/Qris1.jpeg`. Pastikan file tersebut berisi QRIS toko yang aktif dan benar. Jika file QRIS Anda memiliki nama atau lokasi berbeda, atur `QRIS_IMAGE` di `.env`, misalnya:

```dotenv
QRIS_IMAGE=images/qris-toko.png
```

Simpan gambar sesuai lokasi relatif terhadap folder `public`. Jangan gunakan QRIS contoh yang bukan milik toko untuk menerima pembayaran.

Jalankan server Laravel:

```bash
php artisan serve
```

Terminal ini harus tetap terbuka. Buka alamat yang ditampilkan, biasanya <http://127.0.0.1:8000>. Untuk pengembangan lokal, buka terminal kedua di folder proyek dan jalankan Vite:

```bash
npm run dev
```

Biarkan kedua proses berjalan selama menggunakan situs. `npm run dev` diperlukan untuk menyajikan aset saat pengembangan; untuk penggunaan tanpa Vite, jalankan `npm run build`.

### 5. Akun dummy untuk login

Seeder menyiapkan dua akun dummy yang siap digunakan:

- Admin: username `admin`, kata sandi `admin123`
- Kasir: username `kasir`, kata sandi `kasir123`

Masuk menggunakan username atau email akun tersebut. Setelah seeder dijalankan ulang, kata sandi kedua akun akan tetap disetel ke kredensial dummy di atas. Jangan gunakan akun dummy ini pada lingkungan produksi.

### 6. Cara pelanggan memesan

1. Masuk dengan akun pelanggan.
2. Buka **Menu**, pilih produk yang tersedia, tentukan jumlah, lalu tambahkan ke keranjang. Produk dengan harga yang belum diatur tidak dapat dipesan secara online.
3. Buka **Keranjang**, periksa jumlah dan total, lalu pilih **Lanjut ke pembayaran**.
4. Pada checkout, tambahkan catatan pesanan jika perlu, kemudian buat pesanan.
5. Di halaman pembayaran, pindai QRIS yang ditampilkan. Setelah membayar, unggah bukti pembayaran yang jelas. Isi kontak dan detail pengiriman; pilih data profil atau masukkan data lain jika ingin menggunakan informasi berbeda. Untuk pengantaran, isi alamat tujuan. Biaya pengiriman/kurir menjadi tanggungan pembeli.
6. Setelah bukti dikirim, pesanan menunggu pemeriksaan admin. Buka **Dasbor** atau **Pesanan Saya** untuk melihat status dan riwayat pesanan.

### 7. Hak akses admin dan kasir

- Admin dapat mengelola seluruh aplikasi: inventaris, pengguna, pesanan, pembayaran, dan profil. Admin tidak dapat membuka POS kasir.
- Kasir dapat membuka kasir POS serta daftar semua penjualan. Login kasir otomatis diarahkan ke kasir POS.
- Akun pelanggan dapat membuka dashboard, keranjang, dan checkout.

### 8. Cara admin mengelola aplikasi

1. Masuk menggunakan akun yang sudah diberi peran admin, lalu buka `/admin`.
2. Buka **Lihat semua pesanan** untuk melihat pesanan online dan pesanan di toko. Pilih pesanan online untuk memeriksa pelanggan, item, total, kontak, catatan, alamat, dan bukti pembayaran.
3. Admin dapat menyetujui atau menolak pembayaran yang sudah memiliki bukti.
4. Admin dapat membuka **Inventaris** untuk menambah, mengubah, atau menghapus produk dan stok.
5. Admin dapat membuka **Pengguna** untuk menambah, mengubah, atau menghapus akun.
6. Periksa status pesanan pada daftar pesanan atau dasbor admin.

### 9. Kelola menu, stok, kasir, dan laporan

- **Inventaris:** Admin dapat menambah, mengubah, menghapus, dan memperbarui stok produk.
- **Pengguna:** Admin dapat menambah, mengubah, atau menghapus akun pengguna.
- **Penjualan di toko:** Login sebagai kasir, lalu buka **Kasir POS**, pilih produk dan jumlah, masukkan diskon atau pajak bila diperlukan, pilih metode pembayaran, lalu simpan transaksi. Periksa ringkasan sebelum mencatat penjualan.
- **Semua penjualan:** Kasir dapat membuka daftar semua penjualan untuk melihat pesanan online dan transaksi POS.
- **Laporan:** Buka daftar pesanan/laporan, pilih tampilan harian atau bulanan untuk memeriksa hasil penjualan. Untuk ekspor, pilih bulan dan tahun terlebih dahulu; tombol ekspor akan mengunduh laporan yang dapat dibuka dengan Excel atau aplikasi spreadsheet yang mendukung CSV.

### 10. Bahasa, berhenti, dan pengujian

Gunakan pilihan bahasa di navigasi situs untuk beralih antara Bahasa Indonesia dan English. Untuk menghentikan server lokal, kembali ke terminal yang menjalankan proses lalu tekan `Ctrl+C`.

Jalankan tes proyek dengan:

```bash
php artisan test
```

### 11. Pemesanan QR di meja (Wi-Fi yang sama)

Fitur ini memungkinkan pelanggan memesan dari meja tanpa login. Kode QR berisi alamat `/meja/{token}` yang dibuat dari `APP_URL`, jadi jangan meng-hardcode `localhost` atau `127.0.0.1`.

1. Pastikan komputer/laptop dan HP pelanggan terhubung ke **Wi-Fi yang sama**.
2. Cari alamat IP LAN komputer, misalnya `192.168.1.10` (di Windows: `ipconfig`, lihat *IPv4 Address* pada adapter Wi-Fi).
3. Atur `.env`:
   ```dotenv
   APP_URL=http://192.168.1.10:8000
   ```
   Sesuaikan IP dan port. Jika `APP_URL` masih `localhost`, halaman **Meja QR** di admin akan menampilkan peringatan dan QR hanya bisa dipindai dari perangkat yang sama.
4. Jalankan server agar bisa diakses HP di jaringan yang sama:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
   Jalankan `npm run build` bila belum pernah build aset. Buka firewall Windows jika HP tidak bisa mengakses alamat tersebut.
5. Masuk sebagai **admin**, buka **Meja QR**, tambah nomor meja, lalu unduh atau cetak kode QR yang muncul otomatis. Tombol **Perbarui token** membuat QR lama tidak berlaku lagi; meja yang dinonaktifkan juga menolak QR-nya.
6. Pemindai QR di HP membuka menu khusus meja: pencarian, tab kategori, tambah/kurangi jumlah, catatan per item, lalu **Lihat Pesanan** untuk mengisi nama pemesan dan memilih **QRIS** atau **Tunai di kasir**. Harga dan total selalu dihitung ulang di server; stok dicegat saat checkout dan pesanan ganda dicegah dengan idempotency key.
7. Halaman status pelanggan memperbarui otomatis tahap **Diterima → Diproses → Selesai** dan hanya bisa melihat pesanannya sendiri.
8. Masuk sebagai **kasir**, buka **Pesanan QR & Dine-in**. Pesanan meja QR muncul otomatis lewat polling; kasir mengonfirmasi pembayaran secara manual, mengubah status, dan mencetak struk. Di **Kasir POS**, pilih jenis **Kasir**, **Dine-in**, atau **Take away**; pesanan dine-in dan take away masuk ke antrean serta laporan penjualan yang sama.

Untuk menguji tanpa HP, buka tautan `/meja/{token}` langsung di browser desktop; scan QR dari perangkat lain tetap perlu diuji langsung di HP pada Wi-Fi yang sama.

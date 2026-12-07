# Travelink

Prototipe reservasi hotel di Indonesia untuk UAS Teknologi Web. PHP native merender halaman dan memproses formulir. MariaDB menyimpan akun, hotel, tipe kamar, dan reservasi.

## Menjalankan di XAMPP

1. Jalankan **MySQL** dari XAMPP Control Panel.
2. Buka terminal di folder proyek. Gunakan PHP 8.2 dari XAMPP dengan ekstensi `pdo_mysql` dan `mbstring`.
3. Siapkan database dan jalankan server lokal.

```powershell
php database/install.php
php -S 127.0.0.1:8000 -t public
```

Buka [Travelink](http://127.0.0.1:8000/). Jika perintah `php` belum tersedia, gunakan `C:/xampp/php/php.exe` pada kedua perintah. Untuk Apache, arahkan document root ke folder `public`.

Setup memakai database `travelink_uas` di `127.0.0.1:3306`, dengan akun lokal XAMPP `root` dan kata sandi kosong. Atur `TRAVELINK_DB_HOST`, `TRAVELINK_DB_PORT`, `TRAVELINK_DB_NAME`, `TRAVELINK_DB_USER`, dan `TRAVELINK_DB_PASSWORD` sesuai instalasi. Jalankan ulang `php database/install.php` pada instalasi lama untuk menambahkan hotel demo ke setiap kota di daftar Destinasi yang belum punya hotel. Setup mempertahankan data yang sudah ada.

## Mencoba reservasi

| Peran | Email | Kata sandi demo |
| --- | --- | --- |
| Customer | `rania@contoh.id` | `demo123` |
| Admin | `admin@travelink.id` | `admin123` |

Mulai dari **Beranda → Destinasi → Pulau → Provinsi → Kota**, lalu pilih kamar dari daftar hotel kota. Masuk sebagai customer, periksa ringkasan, lalu konfirmasi. Kode yang sama muncul di **Pesanan Saya** dan dashboard admin. Admin dapat membatalkan reservasi sebelum check-in atau menandainya selesai mulai tanggal check-out.

Tarif diambil dari database dan dihitung ulang saat konfirmasi. PHP memeriksa stok per malam di dalam transaksi MariaDB dan menyimpan tarif serta total bersama reservasi. Gunakan data contoh saat demo.

Siluet pulau pada halaman Destinasi berasal dari data [Natural Earth 1:50m](https://www.naturalearthdata.com/downloads/50m-cultural-vectors/).

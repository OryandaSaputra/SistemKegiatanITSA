# Panduan Instalasi — Sistem Kegiatan ITSA (Windows + MAMP)

Panduan ini menggunakan MAMP untuk MySQL dan PHP CLI. Project dijalankan melalui `php artisan serve`, sehingga PHP yang dikenali PowerShell harus sesuai dengan PHP MAMP.

## 1. Persyaratan sistem

- Windows 10/11.
- MAMP dengan MySQL aktif.
- PHP 8.3 atau lebih baru (paket ini disiapkan untuk Laravel 13).
- Composer 2.
- Ekstensi PHP: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml`, dan `xmlwriter`.
- Ekstensi `pdo_sqlite`/`sqlite3` juga diperlukan bila ingin menjalankan test suite bawaan yang menggunakan SQLite in-memory.

Node.js/npm tidak diperlukan untuk build frontend paket ini. SweetAlert2 dan Lucide dimuat dari CDN, sehingga koneksi internet diperlukan saat browser membuka halaman. Bila SweetAlert2 tidak dapat dimuat, pesan flash HTML tetap terlihat dan konfirmasi memakai fallback browser.

## 2. Ekstrak project

Ekstrak ZIP ke folder kerja, misalnya:

```text
D:\itsa_laravel13
```

Buka PowerShell pada folder tersebut:

```powershell
cd D:\itsa_laravel13
```

## 3. Pastikan PHP MAMP dikenali PowerShell

Pada instalasi MAMP Windows yang digunakan dalam panduan ini, PHP berada di:

```text
C:\MAMP\bin\php\php8.3.1
```

Periksa versi PHP:

```powershell
& "C:\MAMP\bin\php\php8.3.1\php.exe" -v
```

Untuk sesi PowerShell saat ini, tambahkan folder PHP ke PATH:

```powershell
$env:Path = "C:\MAMP\bin\php\php8.3.1;$env:Path"
php -v
php --ini
```

Agar permanen:

1. Buka Start dan cari **Edit the system environment variables**.
2. Klik **Environment Variables**.
3. Pada User variables, pilih `Path` lalu klik **Edit**.
4. Tambahkan `C:\MAMP\bin\php\php8.3.1`.
5. Simpan, tutup PowerShell, lalu buka terminal baru.
6. Jalankan `php -v` dan `where.exe php` untuk memastikan executable yang dipakai adalah PHP MAMP.

Jika versi folder PHP MAMP berbeda, sesuaikan semua path pada panduan ini dengan folder yang benar.

## 4. Konfigurasi SSL PHP untuk Google OAuth (Windows/MAMP)

Langkah ini penting jika login Google menghasilkan `cURL error 60: unable to get local issuer certificate`.

Buat folder sertifikat dan unduh CA bundle:

```powershell
New-Item -ItemType Directory -Force "C:\MAMP\certs"
Invoke-WebRequest -Uri "https://curl.se/ca/cacert.pem" -OutFile "C:\MAMP\certs\cacert.pem"
```

Buka file `php.ini` aktif. Pada MAMP Windows contoh lokasinya:

```text
C:\MAMP\bin\php\php8.3.1\php.ini
```

Pastikan file yang diedit adalah `php.ini` (Configuration settings), bukan `php.ini-development` atau `php.ini-production`.

Tambahkan atau sesuaikan baris berikut:

```ini
curl.cainfo = "C:\MAMP\certs\cacert.pem"
openssl.cafile = "C:\MAMP\certs\cacert.pem"
```

Simpan, buka PowerShell baru, lalu periksa:

```powershell
php --ini
php -i | findstr /I "curl.cainfo"
php -i | findstr /I "openssl.cafile"
```

Tes koneksi HTTPS dengan file sementara:

```powershell
@'
<?php
$ch = curl_init("https://www.googleapis.com");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_exec($ch);
if (curl_errno($ch)) {
    echo "SSL ERROR: " . curl_error($ch) . PHP_EOL;
    exit(1);
}
echo "SSL VERIFICATION OK" . PHP_EOL;
curl_close($ch);
'@ | Set-Content -Path .\test-ssl.php -Encoding ASCII

php .\test-ssl.php
Remove-Item .\test-ssl.php
```

Jangan menonaktifkan verifikasi SSL (`verify=false`) sebagai jalan pintas.

## 5. Pasang dependency PHP

ZIP final tidak menyertakan folder `vendor`. Pasang dependency menggunakan file `composer.lock`:

```powershell
composer install --prefer-dist --no-interaction
```

Jika Composer belum dikenali, pasang Composer 2 dan pastikan Composer menggunakan PHP MAMP yang sama (`where.exe php`).

## 6. Buat file `.env`

PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Jangan menimpa `.env` yang sudah berisi kredensial lokal kecuali memang ingin membuat konfigurasi baru.

## 7. Buat database MySQL melalui MAMP

1. Jalankan MAMP dan start MySQL.
2. Periksa port MySQL pada pengaturan MAMP. Gunakan port yang benar-benar ditampilkan oleh instalasi Anda.
3. Buat database bernama `itsa_events` dengan collation `utf8mb4_unicode_ci` melalui phpMyAdmin atau MySQL client.

Contoh SQL:

```sql
CREATE DATABASE itsa_events
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Sesuaikan bagian database pada `.env`. Contoh jika MySQL MAMP menggunakan port 3306:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=itsa_events
DB_USERNAME=root
DB_PASSWORD=
```

Jika MAMP Anda menggunakan port atau password berbeda, gunakan nilai dari pengaturan MAMP.

## 8. Jalankan migration dan seeder

```powershell
php artisan optimize:clear
php artisan migrate --seed
php artisan storage:link
```

Migration terbaru menambahkan indeks komposit untuk pola query daftar pengajuan, antrean pemeriksaan, dan dashboard. Migration tidak menghapus tabel atau data yang sudah ada. Jika database baru, jalankan seluruh migration dari awal.

Seeder akun demo dinonaktifkan secara default (`ITSA_DEMO_ACCOUNTS=false`). Untuk instalasi normal, buat akun melalui perintah berikut dan masukkan password secara interaktif:

```powershell
php artisan itsa:create-user admin "Nama Admin" admin@kampus.ac.id admin-baru
php artisan itsa:create-user kaprodi "Nama Kaprodi" kaprodi@kampus.ac.id kaprodi-baru
```

Reset password:

```powershell
php artisan itsa:reset-password kaprodi-baru
```

Jika Anda memang memerlukan akun demo lokal, aktifkan `ITSA_DEMO_ACCOUNTS=true` hanya pada `.env` lokal dan isi kedua password demo dengan password kuat sebelum menjalankan seeder. Seeder akan menolak membuat akun demo bila password belum diisi. Jangan aktifkan akun demo di produksi.

Jangan gunakan password demo pada server produksi. Set `ITSA_DEMO_ACCOUNTS=false` setelah instalasi lokal.

## 9. Konfigurasi Google OAuth untuk Mahasiswa

### Google Cloud Console

1. Pilih project Google Cloud yang digunakan aplikasi.
2. Buka **Google Auth Platform → Branding** dan lengkapi nama aplikasi serta email dukungan.
3. Buka **Audience**. Jika menggunakan External dan aplikasi berstatus Testing, tambahkan akun Google mahasiswa yang akan diuji pada bagian **Test users**.
4. Buka **Clients** dan buat OAuth Client ID bertipe **Web application**.
5. Tambahkan Authorized JavaScript origin:

```text
http://127.0.0.1:8000
```

6. Tambahkan Authorized redirect URI berikut secara persis:

```text
http://127.0.0.1:8000/auth/google/callback
```

### Laravel `.env`

Isi kredensial OAuth yang dihasilkan Google Cloud:

```env
APP_URL=http://127.0.0.1:8000
GOOGLE_CLIENT_ID=isi_client_id
GOOGLE_CLIENT_SECRET=isi_client_secret
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
GOOGLE_ALLOWED_DOMAIN=mahasiswa.pcr.ac.id
```

Setelah menyimpan `.env`:

```powershell
php artisan optimize:clear
```

Aplikasi hanya menerima email mahasiswa pada domain yang dikonfigurasi dan memeriksa status email terverifikasi dari Google. Pada mode External/Testing, akun yang login juga harus ada dalam daftar Test users Google.

Jangan mengirim Client Secret melalui chat, screenshot, atau repositori.

## 10. Jalankan aplikasi

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Buka:

```text
http://127.0.0.1:8000
```

## 11. Pemeriksaan instalasi dan pengujian

Periksa route:

```powershell
php artisan route:list --json
```

Jalankan test suite:

```powershell
php artisan test
```

Jika test suite gagal karena SQLite tidak ditemukan, aktifkan ekstensi `pdo_sqlite` dan `sqlite3` pada `php.ini` CLI MAMP. PHPUnit juga membutuhkan ekstensi `dom`, `mbstring`, dan `xmlwriter`.

Alur manual yang perlu diuji:

1. Login Admin dan Kaprodi menggunakan username/password.
2. Pendaftaran calon Admin dan persetujuan oleh Kaprodi.
3. Login mahasiswa menggunakan akun Google kampus.
4. Pengajuan kegiatan dengan poster dan proposal PDF.
5. Keputusan Admin dan Kaprodi pada proposal.
6. Pengiriman revisi proposal dan pemeriksaan siklus baru.
7. Pengunggahan proposal final bertanda tangan.
8. Pengunggahan LPJ, revisi LPJ, dan persetujuan kedua pemeriksa.
9. Pastikan status selesai hanya setelah Admin dan Kaprodi menyetujui LPJ.
10. Pastikan mahasiswa tidak dapat membuka dokumen milik mahasiswa lain atau halaman Admin/Kaprodi.
11. Periksa layout pada lebar 1440, 1280, 1024, 768, 390, dan 360 piksel.
12. Periksa notifikasi SweetAlert2 pada hasil sukses, validasi, error, dan konfirmasi tindakan.

## 12. Migrasi data dari database lama (opsional)

Jangan impor database SQL lama langsung ke database Laravel. Buat database lama terpisah dan isi konfigurasi berikut pada `.env`:

```env
LEGACY_DB_HOST=127.0.0.1
LEGACY_DB_PORT=3306
LEGACY_DB_DATABASE=itsa_events_lama
LEGACY_DB_USERNAME=root
LEGACY_DB_PASSWORD=
LEGACY_FILES_PATH="D:/path/ke/folder/project-lama"
```

Pastikan folder lama berisi `public/poster`, `public/filePs`, dan `public/fileLpj`. Jalankan:

```powershell
php artisan optimize:clear
php artisan itsa:import-legacy --files="D:/path/ke/folder/project-lama"
```

Password Admin/Kaprodi dari aplikasi lama tidak dipindahkan karena sistem lama menyimpan password dalam bentuk teks biasa. Buat/reset password baru dengan perintah `itsa:create-user` atau `itsa:reset-password`.

## 13. Catatan produksi

- Set `APP_ENV=production`, `APP_DEBUG=false`, dan gunakan HTTPS.
- Atur document root web server ke folder `public`, bukan root project.
- Set `ITSA_DEMO_ACCOUNTS=false`.
- Gunakan kredensial database dan OAuth khusus produksi.
- Atur izin tulis `storage` dan `bootstrap/cache`.
- Jadwalkan backup database dan storage.
- Jangan publikasikan `.env`, token OAuth, log, atau dokumen privat.

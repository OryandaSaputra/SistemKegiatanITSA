# Sistem Kegiatan ITSA

Aplikasi web untuk mengelola pengajuan, pemeriksaan berjenjang, persetujuan, dokumentasi, dan pelaporan kegiatan organisasi ITSA. Sistem dibangun menggunakan Laravel 13 dan menyediakan akses berdasarkan tiga peran pengguna: Mahasiswa, Admin, dan Kaprodi.

## 1. Deskripsi Proyek

Sistem Kegiatan ITSA membantu proses administrasi kegiatan dalam satu aplikasi terintegrasi. Mahasiswa dapat mengajukan kegiatan dan mengirim dokumen. Admin dan Kaprodi memeriksa proposal serta Laporan Pertanggungjawaban (LPJ) secara terpisah. Sistem memperbarui status kegiatan berdasarkan keputusan kedua pemeriksa.

Aplikasi juga menyediakan halaman publik untuk melihat agenda kegiatan yang telah mencapai tahap publikasi.

## 2. Latar Belakang dan Tujuan Pengembangan

Pengelolaan kegiatan organisasi memerlukan proses pengajuan, pemeriksaan dokumen, revisi, persetujuan, dan pelaporan yang terstruktur. Sistem ini dikembangkan untuk mendukung proses tersebut melalui aplikasi berbasis web.

Tujuan pengembangan:

- Memusatkan proses pengajuan dan pengelolaan kegiatan.
- Memfasilitasi pemeriksaan proposal dan LPJ oleh Admin serta Kaprodi.
- Mencatat keputusan, komentar, siklus pemeriksaan, dan riwayat status.
- Menyediakan akses dokumen berdasarkan peran dan kepemilikan kegiatan.
- Memudahkan mahasiswa memantau progres pengajuan dan riwayat kegiatan.

## 3. Fitur Utama

### Mahasiswa

- Login menggunakan akun Google dengan domain email kampus yang dikonfigurasi.
- Mengajukan kegiatan dengan mengisi informasi kegiatan.
- Mengunggah poster dan proposal dalam format yang ditentukan.
- Melihat status dan komentar pemeriksaan.
- Mengirim revisi proposal.
- Mengunggah proposal final bertanda tangan setelah proposal disetujui.
- Mengunggah LPJ dan mengirimkannya untuk pemeriksaan.
- Melihat riwayat kegiatan.
- Melihat dan memperbarui profil.

### Admin

- Mengakses dashboard Admin.
- Melihat antrean pemeriksaan proposal.
- Memberikan keputusan disetujui, revisi, atau ditolak.
- Menambahkan komentar pemeriksaan.
- Memeriksa LPJ.
- Melihat riwayat seluruh kegiatan.

### Kaprodi

- Mengakses dashboard Kaprodi.
- Memeriksa proposal dan LPJ.
- Memberikan keputusan dan komentar pemeriksaan.
- Menyetujui atau menolak permohonan akses calon Admin.
- Melihat riwayat seluruh kegiatan.

### Pengunjung

- Melihat agenda kegiatan yang telah mencapai tahap publikasi.
- Mengakses halaman informasi akses internal dan halaman login.

## 4. Alur Pengelolaan Kegiatan

1. Mahasiswa mengirim informasi kegiatan, poster, dan proposal awal.
2. Admin dan Kaprodi memeriksa proposal secara terpisah.
3. Jika salah satu pemeriksa meminta revisi, mahasiswa memperbaiki proposal dan mengirim siklus revisi berikutnya.
4. Jika salah satu pemeriksa menolak, status kegiatan menjadi ditolak.
5. Jika kedua pemeriksa menyetujui proposal, mahasiswa dapat mengunggah proposal final bertanda tangan.
6. Setelah kegiatan dilaksanakan, mahasiswa mengunggah LPJ.
7. Admin dan Kaprodi memeriksa LPJ secara terpisah.
8. Kegiatan menjadi selesai setelah kedua pemeriksa menyetujui LPJ.

Keputusan pemeriksaan yang digunakan aplikasi:

- `approved`: disetujui.
- `revision`: perlu revisi.
- `rejected`: ditolak.
- `pending`: menunggu pemeriksaan.

## 5. Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| Bahasa backend | PHP 8.3 atau lebih baru |
| Framework | Laravel 13 |
| Database | MySQL atau MariaDB yang kompatibel |
| ORM | Eloquent ORM |
| Template engine | Laravel Blade |
| Frontend | HTML5, CSS3, JavaScript |
| Autentikasi Google | Laravel Socialite |
| Notifikasi dan konfirmasi | SweetAlert2 |
| Ikon | Lucide |
| Dependency manager | Composer |
| Pengujian | PHPUnit 11 |

CSS dan JavaScript aplikasi menggunakan aset statis. Proyek ini tidak memerlukan Node.js atau npm untuk proses build frontend. Google Fonts, Lucide, dan SweetAlert2 dimuat melalui CDN. Karena itu, koneksi internet diperlukan agar aset CDN tersebut dapat dimuat.

## 6. Persyaratan Sistem

- PHP 8.3 atau lebih baru.
- Composer 2.
- MySQL 8 atau MariaDB yang kompatibel.
- Web browser modern.
- Ekstensi PHP: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml`, dan `xmlwriter`.
- Ekstensi `pdo_sqlite` dan `sqlite3` jika ingin menjalankan test suite yang menggunakan SQLite in-memory.
- Kredensial Google OAuth jika fitur login mahasiswa melalui Google akan digunakan.

Node.js dan npm tidak diperlukan untuk menjalankan frontend proyek ini.

## 7. Struktur Folder dan File

```text
sistem-kegiatan-itsa/
├── app/
│   ├── Console/Commands/       # Perintah CLI khusus ITSA
│   ├── Http/
│   │   ├── Controllers/        # Controller aplikasi
│   │   └── Middleware/         # Middleware role
│   ├── Models/                 # Model Eloquent
│   ├── Providers/
│   └── Services/               # Layanan workflow kegiatan
├── bootstrap/
├── config/                     # Konfigurasi Laravel dan ITSA
├── database/
│   ├── migrations/             # Skema database
│   └── seeders/
├── public/
│   ├── css/                    # CSS aplikasi
│   ├── images/                 # Logo dan aset gambar
│   └── js/                     # JavaScript aplikasi
├── resources/
│   └── views/                  # Template Blade
├── routes/
│   ├── console.php
│   └── web.php
├── storage/                    # File runtime dan unggahan lokal
├── tests/
│   └── Feature/                # Pengujian fitur
├── .env.example
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
├── DEVELOPMENT_REPORT.md
├── INSTALLATION.md
├── phpunit.xml
├── README.md
└── TESTING_REPORT.md
```

### Gambaran arsitektur

Aplikasi menggunakan pola MVC Laravel:

- **Model** mengelola data dan relasi database.
- **View** menggunakan Blade untuk menampilkan antarmuka.
- **Controller** menangani request dan menghubungkan proses aplikasi.
- **Service** `EventWorkflowService` mengelola perubahan status dan siklus persetujuan kegiatan.
- **Middleware** memeriksa status akun dan hak akses berdasarkan role.

Tabel utama database meliputi `users`, `student_profiles`, `events`, `event_documents`, `event_approvals`, `event_status_histories`, dan `admin_access_requests`.

## 8. Panduan Instalasi

Panduan instalasi yang lebih terperinci, termasuk konfigurasi Windows dan MAMP, tersedia pada [`INSTALLATION.md`](INSTALLATION.md).

### Langkah 1. Clone repository

Ganti `USERNAME` dengan nama akun GitHub pemilik repository.

```bash
git clone https://github.com/USERNAME/sistem-kegiatan-itsa.git
cd sistem-kegiatan-itsa
```

### Langkah 2. Instal dependency PHP

```bash
composer install
```

### Langkah 3. Buat file environment

Linux/macOS:

```bash
cp .env.example .env
```

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Buat application key:

```bash
php artisan key:generate
```

### Langkah 4. Siapkan database

Buat database MySQL, misalnya `itsa_events`, kemudian sesuaikan konfigurasi database pada file `.env`.

Contoh:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=itsa_events
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan username, password, dan port dengan konfigurasi MySQL lokal.

### Langkah 5. Jalankan migration dan siapkan storage

```bash
php artisan optimize:clear
php artisan migrate --seed
php artisan storage:link
```

Seeder akun demo tidak aktif secara default. Untuk instalasi normal, buat akun Admin dan Kaprodi melalui perintah CLI pada bagian konfigurasi.

## 9. Konfigurasi Aplikasi

### Google OAuth

Login Google digunakan untuk akun mahasiswa. Buat OAuth Client bertipe Web Application pada Google Cloud Console, lalu atur alamat callback sesuai alamat aplikasi.

Contoh konfigurasi lokal pada `.env`:

```env
APP_URL=http://127.0.0.1:8000

GOOGLE_CLIENT_ID=isi_client_id
GOOGLE_CLIENT_SECRET=isi_client_secret
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
GOOGLE_ALLOWED_DOMAIN=mahasiswa.pcr.ac.id
```

Alamat redirect yang didaftarkan pada Google Cloud Console harus sama persis dengan nilai `GOOGLE_REDIRECT_URI`.

Domain `mahasiswa.pcr.ac.id` merupakan nilai bawaan pada konfigurasi proyek. Ubah hanya jika kebijakan domain akun mahasiswa yang digunakan memang berbeda.

Jangan memasukkan Client ID privat, Client Secret, password, atau kredensial lain ke repository.

### Kontak Admin

Jika diperlukan, isi informasi kontak pada `.env`:

```env
ITSA_ADMIN_EMAIL=
ITSA_ADMIN_WHATSAPP=
```

Nomor WhatsApp menggunakan format internasional tanpa tanda `+`, sesuai keterangan pada `.env.example`.

### Membuat akun Admin dan Kaprodi

Jalankan perintah berikut setelah migration selesai:

```bash
php artisan itsa:create-user admin "Nama Admin" admin@kampus.ac.id admin-itsa
php artisan itsa:create-user kaprodi "Nama Kaprodi" kaprodi@kampus.ac.id kaprodi-itsa
```

Terminal akan meminta password secara interaktif. Password minimal 10 karakter.

Untuk mengatur ulang password:

```bash
php artisan itsa:reset-password admin-itsa
```

Jangan mengaktifkan akun demo pada server produksi. Pertahankan `ITSA_DEMO_ACCOUNTS=false`.

### Migrasi data dari sistem lama (opsional)

Proyek menyediakan perintah `itsa:import-legacy` untuk mengimpor data dari database ITSA lama. Proses ini memerlukan konfigurasi koneksi `LEGACY_DB_*` dan lokasi file lama `LEGACY_FILES_PATH` pada `.env`.

Ikuti bagian migrasi data pada [`INSTALLATION.md`](INSTALLATION.md) sebelum menjalankan proses impor.

## 10. Cara Menjalankan Aplikasi

Jalankan server pengembangan Laravel:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Buka alamat berikut melalui browser:

```text
http://127.0.0.1:8000
```

Periksa daftar route:

```bash
php artisan route:list
```

Jalankan test suite:

```bash
php artisan test
```

Jika pengujian menggunakan SQLite gagal karena ekstensi tidak tersedia, aktifkan `pdo_sqlite` dan `sqlite3` pada PHP CLI. PHPUnit juga memerlukan ekstensi terkait seperti `dom`, `mbstring`, dan `xmlwriter`.

Lihat [`TESTING_REPORT.md`](TESTING_REPORT.md) untuk rincian pemeriksaan yang tercatat dan pengujian yang belum dilakukan. Laporan tersebut menyatakan bahwa pengujian PHPUnit, migration MySQL, Google OAuth end-to-end, browser visual QA, dan benchmark belum dijalankan pada lingkungan pembuat paket.

## 11. Dokumentasi Tampilan

Paket sumber yang dianalisis belum menyertakan screenshot antarmuka aplikasi. Folder `public/images/` berisi aset gambar seperti logo dan poster, bukan dokumentasi screenshot halaman aplikasi.

Jika screenshot ditambahkan, simpan gambar yang sudah dianonimkan pada folder berikut:

```text
docs/
└── screenshots/
    ├── halaman-beranda.png
    ├── dashboard-mahasiswa.png
    ├── dashboard-admin.png
    └── dashboard-kaprodi.png
```

Pastikan screenshot tidak menampilkan alamat email pribadi, nomor telepon, dokumen internal, token, atau data mahasiswa.

## 12. Pengembang

**Nama:** [Nama Pengembang]  
**Peran:** Pengembang  
**Jenis proyek:** Proyek akademik dan portofolio pengembangan perangkat lunak

Lengkapi identitas pengembang sebelum repository dipublikasikan. Cantumkan anggota tim atau kontributor lain jika proyek dikerjakan bersama.

## 13. Lisensi

Lisensi proyek belum ditetapkan secara final.

Saat ini, `composer.json` mencantumkan metadata `MIT`, tetapi paket sumber belum menyertakan file `LICENSE`. Pastikan terlebih dahulu bahwa pengembang memiliki hak untuk melisensikan seluruh kode dan aset, serta telah memperoleh izin yang diperlukan dari organisasi atau institusi terkait.

Jika hak publikasi dan kepemilikan sudah jelas, lisensi MIT dapat dipertimbangkan dengan menambahkan file `LICENSE` yang memuat nama pemegang hak cipta dan tahun yang benar. Jika belum ada izin, jangan mengklaim lisensi MIT dan pertahankan repository dalam status Private.

---

## Keamanan dan Privasi

- Jangan mengunggah file `.env`.
- Jangan mengunggah isi `storage/app/private/` atau `storage/app/public/`.
- Jangan mengunggah log, session, cache, atau compiled Blade views.
- Jangan menyertakan proposal, LPJ, maupun dokumen internal yang berasal dari pengguna aplikasi.
- Periksa logo, poster, dan aset gambar untuk memastikan hak penggunaan dan tidak mengandung data pribadi.
- Gunakan HTTPS dan `APP_DEBUG=false` pada lingkungan produksi.
- Lakukan backup database dan file storage secara terpisah dari repository kode.

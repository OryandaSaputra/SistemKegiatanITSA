# Development Report — Sistem Kegiatan ITSA

Tanggal paket: 16 November 2026  
Basis implementasi: Laravel 13.42.0, PHP 8.3+, Blade, MySQL, Laravel Socialite.

## 1. Ringkasan

Paket ini memperbaiki project Laravel 13 yang diberikan tanpa mengganti framework, menghapus role, atau mengubah tahapan inti pengelolaan kegiatan. Fokus pekerjaan adalah responsivitas UI, notifikasi, efisiensi query, integritas transaksi, keamanan autentikasi, dan dokumentasi.

## 2. Halaman dan komponen UI yang diperbaiki

- Layout aplikasi terautentikasi: sidebar, topbar, footer, dan flash messages.
- Layout publik: beranda, navigasi, dan halaman autentikasi.
- Login dan pendaftaran calon Admin.
- Dashboard Mahasiswa, Admin, dan Kaprodi.
- Daftar pengajuan, form pengajuan, detail pengajuan, revisi proposal, proposal final, dan LPJ.
- Daftar pemeriksaan proposal/LPJ dan halaman keputusan pemeriksa.
- History Mahasiswa dan history seluruh kegiatan.
- Profil Mahasiswa dan edit profil.
- Daftar persetujuan calon Admin.
- Kartu dokumen, badge status, form upload, tabel, dan empty states.

### Responsive layout

- Breakpoint dan layout diatur untuk desktop, tablet, dan smartphone.
- Sidebar berubah menjadi drawer pada viewport tablet/mobile, dengan backdrop dan dukungan tombol Escape.
- Tabel beralih menjadi kartu berlabel pada viewport sampai 1100px sehingga kolom tidak memaksa horizontal scrolling.
- Form, kartu kegiatan, detail, statistik, dan tombol disusun ulang untuk lebar layar kecil.
- Focus state keyboard, target interaksi, dan reduced-motion preference ditambahkan.
- Tidak memaksakan semua konten ke satu viewport apabila mengurangi keterbacaan.

## 3. SweetAlert2

SweetAlert2 dipasang pada layout publik dan layout aplikasi.

- Flash success tampil sebagai toast.
- Validasi dan error tampil sebagai dialog.
- Logout, keputusan pemeriksaan, persetujuan, dan penolakan calon Admin menggunakan dialog konfirmasi.
- Notifikasi hanya dipicu oleh respons server/flash session, bukan hanya event klik.
- Jika CDN tidak tersedia, pesan flash HTML tetap terlihat dan konfirmasi memakai fallback `window.confirm`.
- Tidak ada pemanggilan `alert()` bawaan browser pada JavaScript aplikasi.

SweetAlert2 dimuat dari CDN jsDelivr; koneksi internet diperlukan untuk library tersebut.

## 4. Optimasi database dan query

### Migration tambahan

`2026_11_16_000008_add_query_optimization_indexes.php` menambahkan indeks komposit:

- `users(role, status)`.
- `events(applicant_id, submission_date)`.
- `events(stage, event_date)`.
- `events(stage, submission_date)`.
- `event_approvals(reviewer_role, document_stage, decision, cycle, event_id)`.
- `admin_access_requests(status, created_at)` dan `admin_access_requests(created_at)`.

Migration ini hanya menambahkan indeks; tidak menghapus tabel/kolom dan tidak mengubah isi data.

### Query dan loading

- Statistik dashboard Admin/Kaprodi digabung menjadi dua aggregate query, menggantikan beberapa query count terpisah.
- Upcoming events mengambil poster saja dan membatasi kolom relasi applicant yang dibutuhkan.
- Queue pemeriksaan hanya eager-load applicant; dokumen dan approval lengkap baru diambil pada halaman detail pemeriksaan.
- Filter tanggal menggunakan perbandingan langsung pada kolom tanggal, bukan fungsi `whereDate`, agar indeks tanggal lebih berpeluang digunakan.
- Daftar pengajuan/history tetap menggunakan pagination.
- `Event::latestDocument()` menggunakan relasi yang sudah di-load jika tersedia; jika belum, hanya mengambil dokumen tipe yang diminta.
- Status workflow tidak di-cache karena harus mencerminkan keputusan terbaru Admin dan Kaprodi.

## 5. Keamanan dan integritas proses

- Keputusan pemeriksaan mengunci baris event dan approval dalam transaksi untuk mengurangi race condition.
- Persetujuan/penolakan permohonan Admin mengunci request dan akun terkait.
- Pembuatan calon Admin dan update profil menggunakan transaksi.
- Upload file dibersihkan bila transaksi database gagal, untuk menghindari file yatim.
- Nama file asli disimpan menggunakan basename.
- Preview dokumen menambahkan `X-Content-Type-Options: nosniff` dan `Cache-Control: private, no-store`.
- Akses dokumen memeriksa status akun, role, dan kepemilikan event.
- Login Google memeriksa domain email, klaim email terverifikasi, konflik Google ID, role, dan status akun. Akun mahasiswa nonaktif tidak diaktifkan otomatis oleh callback Google.
- Seeder akun demo dinonaktifkan secara default dan menolak password demo kosong.

## 6. Refactoring dan maintainability

- Controller yang menangani dashboard, queue review, akses Admin, registrasi, profil, dokumen, dan workflow dirapikan.
- Relasi model diberi return type Eloquent yang eksplisit.
- Model Event, User, EventApproval, EventDocument, EventStatusHistory, StudentProfile, dan AdminAccessRequest ditata ulang dengan fillable/casts/relasi yang jelas.
- JavaScript diubah menjadi modul IIFE dengan event handling terkelompok, tanpa global variable tambahan.
- Konfirmasi form menggunakan event submit sehingga juga bekerja untuk keyboard submission.
- Dokumentasi instalasi disesuaikan dengan Windows MAMP dan konfigurasi SSL PHP CLI.

## 7. Performa frontend

- Gambar poster menggunakan lazy loading dan async decoding.
- CSS/JS tetap berupa aset statis tanpa bundler wajib.
- Sidebar mobile tidak memerlukan library tambahan.
- Google Fonts memakai preconnect.
- Aset Lucide dan SweetAlert2 menggunakan CDN versi mayor/pinned URL yang ditentukan di layout.

## 8. Hasil QA

Pemeriksaan statis yang dijalankan dan hasil aktual tercatat pada `TESTING_REPORT.md`.

Belum dilakukan pada lingkungan pembuat: PHPUnit, migration MySQL, Google OAuth end-to-end, browser visual QA di enam viewport, dan benchmark Lighthouse/response-time. Hal tersebut memerlukan ekstensi PHP/database/browser serta kredensial Google yang hanya tersedia pada lingkungan lokal pengguna.

## 9. Instalasi dan file akhir

- `composer.json` dan `composer.lock` disertakan.
- `.env.example` disertakan tanpa Client ID/Secret atau password demo.
- `.env`, `vendor`, `node_modules`, cache, compiled Blade views, dan log tidak disertakan.
- Ikuti `INSTALLATION.md` untuk instalasi pada Windows + MAMP.

## 10. Status kesiapan

Paket telah melewati pemeriksaan sintaks PHP, kompilasi Blade, pemeriksaan JavaScript, parsing CSS, validasi JSON dependency, dan pemeriksaan route. Paket siap untuk dipasang dan diuji pada lingkungan lokal yang memenuhi persyaratan. Paket belum boleh dianggap production-ready sebelum seluruh pengujian integrasi dan browser QA lokal selesai.

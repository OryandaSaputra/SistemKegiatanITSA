# Laporan Pemeriksaan dan QA — Sistem Kegiatan ITSA

Paket: `itsa_laravel13.zip` (sumber yang diterima pada 16 November 2026)

## Perubahan yang diterapkan

- Responsive CSS tambahan untuk desktop/tablet/mobile, termasuk layout tabel berbentuk kartu pada viewport <= 1100px.
- Sidebar mobile dengan backdrop, close action, Escape, dan aria-expanded.
- SweetAlert2 untuk flash success/error/validation dan konfirmasi form penting; fallback tersedia jika CDN gagal dimuat.
- Aggregate query dashboard untuk mengurangi jumlah query statistik.
- Eager loading terbatas untuk poster dan identitas yang diperlukan.
- Filter tanggal menggunakan perbandingan langsung pada kolom `DATE` agar indeks tanggal dapat digunakan.
- Migration indeks komposit untuk event, approval, user role/status, dan antrean permohonan Admin.
- Row locking pada keputusan pemeriksaan dan persetujuan calon Admin.
- Transaksi pendaftaran Admin dan pembaruan profil.
- Upload file dibersihkan jika transaksi database gagal.
- Google OAuth memeriksa email terverifikasi, domain kampus, kepemilikan Google ID, serta tidak mengaktifkan ulang akun mahasiswa yang nonaktif.
- Dokumentasi instalasi diperbarui untuk Windows MAMP dan konfigurasi CA certificate.

## Pemeriksaan yang benar-benar dijalankan

| Pemeriksaan | Hasil |
|---|---|
| `php -l` seluruh PHP di app/bootstrap/config/database/routes/tests/public | Lulus, 58 file |
| Blade compile menggunakan Laravel BladeCompiler | Lulus, 30 template |
| `node --check public/js/itsa.js` | Lulus |
| Parsing CSS menggunakan tinycss2 | Lulus, 378 top-level rules, 0 parse error |
| Validasi JSON `composer.json` | Lulus |
| Pemeriksaan versi lockfile | Laravel Framework v13.42.0, Socialite v5.32.0 |
| `php artisan route:list --json` | Lulus, 53 route terdaftar |
| ZIP integrity | Lulus; `unzip -t` tidak menemukan kerusakan arsip |

## Pemeriksaan yang belum dapat dijalankan di lingkungan pembuat

| Pemeriksaan | Status dan alasan |
|---|---|
| `composer install` | Tidak dijalankan; Composer CLI tidak tersedia pada lingkungan pembuat. `composer.json` dan `composer.lock` disertakan. |
| PHPUnit / `php artisan test` | Tidak dapat dijalankan karena PHP CLI pembuat tidak memiliki ekstensi `dom`, `mbstring`, `xmlwriter`, dan `pdo_sqlite`. |
| Migration terhadap MySQL | Belum dijalankan karena ekstensi `pdo_mysql` tidak tersedia pada lingkungan pembuat. |
| Browser QA pada 1440/1280/1024/768/390/360 px | Belum dijalankan; tidak ada browser automation runtime pada lingkungan ini. |
| Google OAuth end-to-end | Belum dijalankan; memerlukan Client ID/Secret, akun Test User, dan lingkungan browser pengguna. |
| Benchmark response time/Lighthouse | Belum dijalankan; tidak ada server MySQL dan browser benchmark aktif. |

## Catatan penting

- Perubahan database hanya berupa migration indeks tambahan; tidak menghapus atau mengganti tabel dan kolom existing.
- SweetAlert2 dan Lucide dimuat melalui CDN, sehingga koneksi internet diperlukan untuk fitur visual library. Pesan flash tetap memiliki fallback HTML.
- Jangan menyatakan aplikasi siap produksi sebelum migration, PHPUnit, alur bisnis, OAuth, dan responsive browser QA berhasil dijalankan pada lingkungan MAMP pengguna.
- Jika `php artisan test` dijalankan lokal, pastikan PHP CLI MAMP mengaktifkan `pdo_sqlite`, `sqlite3`, `dom`, `mbstring`, dan `xmlwriter`.

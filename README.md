# SiJurnal

Absensi per mapel + jurnal mengajar guru. Laravel 13, MySQL, Tailwind v4.

Agent/developer: baca `agent.md` dulu (alur kerja dengan `todo.md` dan `history.log`).

## Setup

1. Jalankan MySQL (DBngin/Herd) dan buat database `sijurnal`. Sesuaikan `DB_*` di `.env`.
2. Install & migrasi:

```bash
composer install && npm install && npm run build
php artisan migrate --seed
```

Seeder membuat akun admin, jam pelajaran 1–10, dan indikator alat ajar default. Di `APP_ENV=local` juga ada data demo
(kelas, siswa, mapel, akun guru). Username dan password awal ada di `database/seeders/DatabaseSeeder.php` dan `DemoSeeder.php`.
**Ganti password admin setelah deploy.**

## Alur

- **Admin**: master data siswa, kelas, guru, mapel, jam pelajaran, indikator alat ajar. Dashboard menampilkan peta kelas × jam
  (merah = bentrok) dan jurnal yang belum diisi. Admin bisa menghapus absensi yang salah input.
- **Guru**: Isi Absensi (pilih kelas, boleh lebih dari satu untuk kelas gabungan, lalu mapel, tanggal, rentang jam) → semua siswa otomatis
  hadir → simpan → langsung ke form jurnal. Jurnal hanya bisa dibuat dari absensi.
- **Laporan (admin)**: rekap kehadiran per kelas/per siswa dan rekap jurnal per guru, export Excel dan cetak/PDF.
- **Import siswa**: Data Siswa → Import Excel (.xlsx/.csv), ada template. NIS yang sudah ada diperbarui.
- **Ganti password**: ikon kunci di bawah sidebar.
- **Proteksi bentrok**: kalau kelas yang sama (atau guru yang sama) sudah punya sesi di jam yang beririsan pada tanggal itu, muncul
  peringatan beserta nama guru pengisinya. Tetap bisa disimpan setelah konfirmasi (untuk team teaching).

## Test

```bash
php artisan test
```

## Deploy ke Vercel (region Singapura)

Konfigurasi: `vercel.json` (region `sin1`, runtime komunitas `vercel-php@0.9.0` / PHP 8.5), `api/index.php`, `.vercelignore`.
Filesystem Vercel read-only, jadi cache/view Laravel diarahkan ke `/tmp`, log ke stderr, session & cache di database.
Aset (`public/build`) dibangun **lokal** lalu ikut diupload, Vercel tidak menjalankan npm.

1. **Database MySQL di region Singapura** (Vercel tidak menyediakan MySQL), mis. TiDB Cloud Serverless / Aiven / DigitalOcean di `ap-southeast-1` / SGP. Migrasi dari laptop, wajib `APP_ENV=production` supaya data demo tidak ikut:

   ```bash
   APP_ENV=production DB_HOST=... DB_PORT=... DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=... MYSQL_ATTR_SSL_CA=/etc/ssl/cert.pem php artisan migrate --seed --force
   ```

2. **Environment variable** di Vercel (Project → Settings → Environment Variables, Production):
   `APP_KEY` (dari `php artisan key:generate --show`), `APP_URL` (https://domain-kamu), `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`,
   dan bila database wajib TLS: `MYSQL_ATTR_SSL_CA=/etc/pki/tls/certs/ca-bundle.crt`. Variabel lain sudah ada di `vercel.json`.

3. **Deploy**: `npm run deploy` (build aset lalu `vercel deploy --prod`; pertama kali akan diminta login & link project). Node project harus 22.x (sudah di `package.json` `engines`).

4. Login `admin` / `password`, langsung ganti password (ikon kunci).

Batasan Vercel: upload maks ±4,5 MB per request (import Excel lebih besar akan ditolak Vercel), cold start beberapa detik setelah lama tidak dipakai,
dan repo runtime `vercel-php` sudah diarsipkan pemiliknya (Okt 2026), jadi tidak ada update lagi.

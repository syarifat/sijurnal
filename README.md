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

Seeder membuat akun admin, jam pelajaran 1–10, dan indikator alat ajar default. Di `APP_ENV=local` juga dijalankan
`MasterSeeder`: master data contoh yang realistis (4 jurusan TKJ/RPL/DKV/AKL, 24 rombel, ±800 siswa, 38 guru, 20 mapel Kurikulum Merdeka).
Semua akun berpassword `password`. Username guru ASN = NIP 18 digit, guru honorer = `nama_belakang` (mis. `anisa_rahmawati`), lihat menu Data Guru.
Di server lain jalankan manual (aman diulang, tidak dobel): `php artisan db:seed --class=MasterSeeder --force`.
**Ganti password admin setelah deploy.**

## Alur

- **Admin**: master data siswa, kelas, guru, mapel, jam pelajaran, indikator alat ajar. Dashboard menampilkan peta kelas × jam
  (merah = bentrok) dan jurnal yang belum diisi. Admin bisa menghapus absensi yang salah input.
- **Guru**: Isi Absensi (pilih kelas, boleh lebih dari satu untuk kelas gabungan, lalu mapel, tanggal, rentang jam) → semua siswa otomatis
  hadir → simpan → langsung ke form jurnal. Jurnal hanya bisa dibuat dari absensi.
- **Laporan (admin)**: rekap kehadiran per kelas/per siswa dan rekap jurnal per guru, export Excel dan cetak/PDF.
- **Import siswa**: Data Siswa → Import Excel (.xlsx/.csv), ada template. NIS yang sudah ada diperbarui.
- **Ganti password**: ikon kunci di bawah sidebar.
- **Alat ajar**: admin menentukan dokumen wajib per tahun ajaran (Master Data → Alat Ajar, bisa "Salin dari Tahun Lalu"). Guru upload
  di menu Alat Ajar (satu file per dokumen, upload ulang mengganti). Admin melihat kelengkapan dan mengunduh file di Rekap Alat Ajar.
- **Tahun ajaran**: satu tahun aktif (badge di sidebar); semester Ganjil/Genap dihitung dari tanggal. Ganti tahun: Tahun Ajaran →
  Tambah (tidak aktif) → Naikkan Kelas (X→XI, XI→XII, XII lulus/nonaktif, tahun baru jadi aktif) → import siswa baru kelas X.
  Rekap bisa difilter per tahun ajaran dan semester; riwayat tahun lalu tetap memakai kelas siswa saat absen.
- **Proteksi bentrok**: kalau kelas yang sama (atau guru yang sama) sudah punya sesi di jam yang beririsan pada tanggal itu, muncul
  peringatan beserta nama guru pengisinya. Tetap bisa disimpan setelah konfirmasi (untuk team teaching).

## Test

```bash
php artisan test
```

## Deploy ke Vercel (region Singapura)

Konfigurasi: `vercel.json` (region `sin1`, runtime komunitas `vercel-php@0.9.0` / PHP 8.5), `api/index.php`, `.vercelignore`.
Filesystem Vercel read-only, jadi (lewat `.env.production`) cache/view Laravel diarahkan ke `/tmp`, log ke stderr, session & cache di database.
Aset (`public/build`) dibangun **lokal** dan **di-commit** (tidak di `.gitignore`), Vercel tidak menjalankan npm. Setiap kali tampilan berubah: `npm run build` lalu commit `public/build`.

1. **MySQL di VPS** (MySQL 8; Vercel tidak menyediakan MySQL). Idealnya VPS di Singapura/Indonesia, karena setiap query berjalan dari Vercel `sin1` ke VPS.
   IP Vercel berubah-ubah (IP statis hanya di paket berbayar), jadi port MySQL harus terbuka ke internet. Karena itu user wajib TLS dan password kuat.

   ```bash
   # di VPS
   sudo mysql -e "SHOW VARIABLES LIKE 'have_ssl'"       # harus YES (MariaDB: pasang sertifikat sendiri)
   # /etc/mysql/mysql.conf.d/mysqld.cnf -> bind-address = 0.0.0.0, lalu: sudo systemctl restart mysql
   sudo ufw allow 3306/tcp                              # plus firewall panel penyedia VPS bila ada
   sudo mysql -e "CREATE DATABASE sijurnal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     CREATE USER 'sijurnal'@'%' IDENTIFIED BY 'GANTI-password-panjang-acak' REQUIRE SSL;
     GRANT ALL PRIVILEGES ON sijurnal.* TO 'sijurnal'@'%';"
   ```

   ```bash
   # di laptop, folder project: ambil sertifikat CA MySQL (publik, aman diupload)
   mkdir -p database/certs && ssh user@IP-VPS 'sudo cat /var/lib/mysql/ca.pem' > database/certs/mysql-ca.pem
   # migrasi + akun admin; wajib APP_ENV=production supaya data demo tidak ikut
   APP_ENV=production DB_HOST=IP-VPS DB_PORT=3306 DB_DATABASE=sijurnal DB_USERNAME=sijurnal DB_PASSWORD='...' \
     MYSQL_ATTR_SSL_CA=database/certs/mysql-ca.pem MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=false php artisan migrate --seed --force
   ```

   **MySQL di Docker** (seperti VPS saat ini, container `satria_db`): `DB_PORT` = port host yang di-publish (`3307->3306` berarti `3307`),
   CA ada di container: `docker exec satria_db cat /var/lib/mysql/ca.pem`. Bisa juga diambil dari luar karena ikut terkirim saat handshake TLS:
   `echo | openssl s_client -starttls mysql -connect IP-VPS:3307 -showcerts` (sertifikat kedua). `bind-address`/`ufw` di host tidak berpengaruh untuk port Docker.

   `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=false` dibutuhkan karena sertifikat bawaan MySQL self-signed dan namanya tidak cocok dengan host.
   Koneksi tetap terenkripsi, tapi identitas server tidak diverifikasi. Untuk verifikasi penuh, pasang sertifikat ber-hostname (mis. Let's Encrypt) di MySQL lalu set `true`.

2. **Cloudflare R2** (file alat ajar): bucket privat (matikan Public Development URL dan custom domain), buat API token
   Object Read & Write khusus bucket itu, lalu isi `R2_*` di `.env.production`. Browser mengupload langsung ke R2, jadi bucket
   perlu CORS (R2 → bucket → Settings → CORS policy):
   ```json
   [{"AllowedOrigins": ["https://sijurnal.satcloud.tech"], "AllowedMethods": ["PUT", "GET"], "AllowedHeaders": ["content-type"], "MaxAgeSeconds": 3600}]
   ```
3. **Environment variable**: semua ada di `.env.production` (tidak ikut terupload/ter-commit). Isi nilai `GANTI-...`,
   lalu di Vercel buka Project → Settings → Environment Variables → Import .env, environment Production.
   `env` di `vercel.json` tidak dipakai karena sudah legacy di Vercel. File `database/certs/mysql-ca.pem` harus ada sebelum deploy.
   Membuat ulang `APP_KEY`: `php artisan key:generate --show`. Jangan ganti key setelah aplikasi dipakai, karena session lama jadi tidak valid.

4. **Deploy**: push ke GitHub (project Vercel terhubung ke repo), atau `npm run deploy` (build aset lalu `vercel deploy --prod`; pertama kali akan diminta login & link project). Node project harus 22.x (sudah di `package.json` `engines`).

5. Login `admin` / `password`, langsung ganti password (ikon kunci).

Koneksi MySQL gagal setelah `DB_TIMEOUT` detik (default 5) bila VPS tidak terjangkau, jadi muncul halaman error, bukan halaman kosong. Cek Logs deployment di Vercel.

Batasan Vercel: upload maks ±4,5 MB per request (import Excel lebih besar akan ditolak Vercel), cold start beberapa detik setelah lama tidak dipakai,
dan repo runtime `vercel-php` sudah diarsipkan pemiliknya (Okt 2026), jadi tidak ada update lagi.

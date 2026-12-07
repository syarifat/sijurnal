# Panduan Agent — SiJurnal

File ini aturan kerja untuk setiap agent (AI maupun manusia) yang mengerjakan folder ini. `CLAUDE.md` dan `AGENTS.md` hanya menunjuk ke sini.

## Alur kerja wajib

1. **Sebelum mulai**: baca `agent.md` (file ini), lalu `todo.md`, lalu ±30 baris terakhir `history.log`. Dari situ kamu tahu apa yang sudah ada dan apa yang belum.
2. **Ambil tugas dari `todo.md`.** Ubah statusnya jadi `[~]` saat mulai. Tugas baru dari user yang belum ada di `todo.md` ditambahkan dulu ke bagian yang sesuai.
3. **Kerjakan**, lalu jalankan `php artisan test` dan `npm run build`. Untuk perubahan tampilan, cek di browser.
4. **Selesai**: ubah status jadi `[x]` di `todo.md`, lalu **tambahkan** catatan ke `history.log`.
5. Item bertanda `[?]` menunggu keputusan user/client. Jangan diputuskan sendiri; tanyakan.

## Format `history.log`

- **Append-only.** Jangan mengedit atau menghapus baris lama. Koreksi ditulis sebagai entri baru.
- Satu entri per perubahan yang berarti:

```
[YYYY-MM-DD HH:MM] <ID todo | -> <judul singkat>
  - <apa yang diubah/dibuat, file utama>
  - <keputusan/asumsi penting, dependency baru, hal yang belum dicek>
```

- Waktu diambil dari `date "+%Y-%m-%d %H:%M"`, jangan dikarang.

## Stack & konvensi

- Laravel 13, PHP 8.5, MySQL (`.env`), Blade + Tailwind v4 (tanpa Livewire/Inertia). Font self-host lewat plugin Vite (`@fonts`).
- Bahasa UI, nama tabel/kolom, dan pesan validasi: **Bahasa Indonesia** (`lang/id/`). Nama tabel ditulis eksplisit di `$table` model.
- Role: `users.role` = `admin` | `guru`, middleware `role:admin` / `role:guru` (`app/Http/Middleware/Role.php`).
- **Master data** (siswa, kelas, guru, mapel, jam, indikator) diatur dari satu config `RESOURCES` di `app/Http/Controllers/Admin/MasterController.php` dengan view `resources/views/master/*`. Master data baru ditambahkan ke config itu, bukan dibuat controller sendiri.
- **Absensi**: satu sesi = guru + mapel + tanggal + rentang jam ke-, bisa multi-kelas (`absensi_kelas`). Cek bentrok ada di `Absensi::bentrok()`. Jurnal selalu menempel ke absensi (1:1).
- **Tampilan**: pakai kelas komponen di `resources/css/app.css` (`card`, `btn btn-primary|btn-light|btn-danger`, `btn-sm`, `input`, `label`, `badge`, `th`, `td`), layout `layouts.app` (`@section('title'|'subtitle'|'actions'|'content')`), dan ikon `@include('partials.icon', ['name' => ...])`. Halaman baru meniru halaman yang sudah ada.
- **Tahun ajaran**: kelas menempel ke `tahun_ajaran` (nama unik per tahun). Daftar kelas untuk input baru pakai `Kelas::aktif()`, pilihan lintas tahun pakai `Kelas::opsi()`. `absensi_siswa.kelas_id` adalah snapshot kelas saat absen: rekap per kelas memakai kolom itu, bukan `siswa.kelas_id`.
- **Alat ajar**: file disimpan di disk `config('filesystems.alat_ajar')` (`AlatAjar::disk()`: `local` saat dev, `r2` di produksi). Upload selalu langsung dari browser lewat URL bertanda tangan (batas request Vercel 4,5 MB), jangan lewat form PHP.
- Test di `tests/Feature/` (SQLite in-memory). Logika baru yang tidak sepele wajib punya test.
- Jangan menambah dependency tanpa alasan. Kalau terpaksa, catat di `history.log`.

## Menjalankan

```bash
composer install && npm install && npm run build
php artisan migrate --seed   # akun awal: lihat database/seeders/
php artisan test
```

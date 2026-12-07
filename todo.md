# TODO — SiJurnal

Status: `[ ]` belum · `[~]` sedang dikerjakan · `[x]` selesai · `[?]` menunggu keputusan client
Aturan pakai ada di `agent.md`. Setiap item yang selesai juga dicatat di `history.log`.

## A. Wajib sebelum dipakai (production)

- [x] **A1. Ganti password** untuk semua akun (admin & guru) dari menu sendiri (ikon kunci di sidebar, /password).
- [x] **A2. Status siswa aktif/nonaktif.** Siswa lulus/pindah tidak bisa dihapus (sudah punya absen) dan tetap muncul di daftar absen. Tambah kolom aktif; daftar absen hanya menampilkan siswa aktif.
- [x] **A3. Tahun ajaran & semester.** Nama kelas (mis. "X TKJ 1") dipakai ulang tiap tahun, jadi rekap per kelas akan mencampur angkatan. Usulan (2026-12-07):
  - menu Tahun Ajaran (mis. 2026/2027, semester Ganjil/Genap), satu periode aktif
  - kelas menempel ke tahun ajaran; absensi_siswa menyimpan kelas siswa saat absen (riwayat tetap benar setelah naik kelas)
  - langkah "Naikkan kelas": X→XI, XI→XII, XII→lulus (nonaktif); siswa baru lewat Import Excel
  - rekap bisa difilter per tahun ajaran/semester (menyelesaikan catatan B1 soal kelas siswa saat ini)
- [x] **A5. Alat ajar = dokumen wajib upload** (menggantikan konsep "indikator alat ajar"; tergantung A3). Keputusan user 2026-12-07:
  - admin membuat daftar alat ajar per tahun ajaran (nama, keterangan, batas waktu, berlaku: setahun/Ganjil/Genap) + salin dari tahun lalu
  - guru upload **per guru** (bukan per mapel/kelas), **tanpa verifikasi** admin (terupload = selesai)
  - admin: rekap guru × alat ajar (progres, unduh file, siapa yang belum)
  - file di **Cloudflare R2** (privat, link unduh sementara, upload langsung dari browser karena batas request Vercel ±4,5 MB). Butuh akun + bucket + API key R2 dari user, dan 1 dependency S3 (league/flysystem-aws-s3-v3)
  - checkbox indikator di form jurnal + tabel indikator_jurnal/indikator_alat_ajar **dihapus**
- [ ] **A4. Kunci absen.** Sekarang guru bisa isi tanggal mundur dan edit kapan saja. Usul: edit maksimal H+1/H+3, setelah itu lewat admin. `[?]` batas hari ditentukan client.

## B. Hampir pasti diminta client

- [x] **B1. Rekap & laporan** (admin, menu Laporan):
  - [x] rekap kehadiran per kelas (sesi, H/I/S/A, % hadir) dalam satu periode, bisa difilter per mapel
  - [x] rekap kehadiran per siswa dalam satu kelas (H/I/S/A, total, %)
  - [x] rekap jurnal per guru (sesi, jurnal terisi/belum) + detail jurnal per guru
  - [x] export Excel (.xlsx) dan cetak / simpan PDF (PDF lewat dialog cetak browser, tanpa library PDF)
  - [ ] `[?]` guru/wali kelas melihat rekap sendiri (terkait B4)
  - [x] rekap per siswa memakai kelas siswa SAAT INI; sejak A3 rekap memakai kelas yang tersimpan di absensi_siswa
- [x] **B2. Import siswa dari Excel** (.xlsx/.csv, termasuk CSV pemisah titik koma) + unduh template. NIS yang ada diperbarui, kelas baru dibuat otomatis, baris gagal dilaporkan.
- [ ] **B3. Guru pengganti (inval).** Siapa yang mengisi absen kalau guru berhalangan? Admin saat ini hanya bisa menghapus, belum bisa mengisi/mengedit. `[?]` aturan dari client.
- [ ] **B4. Role pemantau** (kepsek/wakasek/wali kelas): hanya lihat dashboard & rekap. Wali kelas: rekap kelasnya sendiri. `[?]` role apa saja.

## C. Keterbatasan desain (tanpa jadwal, disepakati tidak pakai jadwal)

- [ ] **C1.** Dashboard hanya bisa menunjukkan sel kosong, bukan "guru yang lupa absen". Jelaskan ke client.
- [ ] **C2.** Siswa yang ditambahkan ke kelas setelah absen dibuat tidak ikut masuk ke absen tersebut saat diedit.

## D. Nice to have

- [ ] **D1.** Notifikasi WhatsApp ke orang tua saat siswa alpa.
- [ ] **D2.** Soft delete absensi (sekarang hapus = permanen beserta jurnal).
- [ ] **D3.** Foto kegiatan di jurnal.
- [ ] **D4.** Deploy: repo git, backup database terjadwal, HTTPS.
- [ ] **D5.** Riwayat edit absensi per perubahan (sekarang hanya editor terakhir).
- [~] **D6. Deploy ke Vercel (region Singapura `sin1`).** Runtime komunitas vercel-php, database MySQL di VPS user (TLS wajib, keputusan user 2026-12-07). Sisa: setup VPS + deploy oleh user (langkah di README).
- [x] **D7. Seeder master data realistis** (SMK 4 jurusan, 24 rombel, guru ber-NIP, mapel Kurikulum Merdeka), semua akun password `password`.

## E. Dokumen

- [ ] **E1. PRD.** Default yang dipakai saat ini menunggu konfirmasi user/client:
  login username, admin akun terpisah · kelas gabungan = satu input multi-kelas · status Hadir/Izin/Sakit/Alpa + keterangan ·
  tanggal boleh mundur, tidak boleh ke depan · jurnal: materi (wajib), kegiatan, catatan, indikator alat ajar ·
  bentrok (kelas sama ATAU guru sama, tanggal sama, jam beririsan) = peringatan + wajib centang konfirmasi, tidak diblokir.

## Tidak dikerjakan (keputusan)

- Jadwal pelajaran: tidak dibutuhkan (keputusan user, 2026-12-05).

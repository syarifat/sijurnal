# TODO — SiJurnal

Status: `[ ]` belum · `[~]` sedang dikerjakan · `[x]` selesai · `[?]` menunggu keputusan client
Aturan pakai ada di `agent.md`. Setiap item yang selesai juga dicatat di `history.log`.

## A. Wajib sebelum dipakai (production)

- [x] **A1. Ganti password** untuk semua akun (admin & guru) dari menu sendiri (ikon kunci di sidebar, /password).
- [x] **A2. Status siswa aktif/nonaktif.** Siswa lulus/pindah tidak bisa dihapus (sudah punya absen) dan tetap muncul di daftar absen. Tambah kolom aktif; daftar absen hanya menampilkan siswa aktif.
- [ ] **A3. Tahun ajaran.** Nama kelas (mis. "X TKJ 1") dipakai ulang tiap tahun, jadi rekap per kelas akan mencampur angkatan. Minimal: tahun ajaran aktif yang menempel di kelas.
- [ ] **A4. Kunci absen.** Sekarang guru bisa isi tanggal mundur dan edit kapan saja. Usul: edit maksimal H+1/H+3, setelah itu lewat admin. `[?]` batas hari ditentukan client.

## B. Hampir pasti diminta client

- [x] **B1. Rekap & laporan** (admin, menu Laporan):
  - [x] rekap kehadiran per kelas (sesi, H/I/S/A, % hadir) dalam satu periode, bisa difilter per mapel
  - [x] rekap kehadiran per siswa dalam satu kelas (H/I/S/A, total, %)
  - [x] rekap jurnal per guru (sesi, jurnal terisi/belum) + detail jurnal per guru
  - [x] export Excel (.xlsx) dan cetak / simpan PDF (PDF lewat dialog cetak browser, tanpa library PDF)
  - [ ] `[?]` guru/wali kelas melihat rekap sendiri (terkait B4)
  - [ ] rekap per siswa memakai kelas siswa SAAT INI; setelah ada tahun ajaran (A3) perlu disesuaikan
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

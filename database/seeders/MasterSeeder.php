<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Master data contoh yang mirip SMK sungguhan: 4 program keahlian, 24 rombel, ±800 siswa,
 * guru ber-NIP (ASN) / username (honorer), mapel Kurikulum Merdeka. Semua akun guru password: password.
 * Deterministik (seed tetap) dan aman dijalankan ulang: data yang sudah ada tidak diduplikasi.
 * Jalankan: php artisan db:seed --class=MasterSeeder
 */
class MasterSeeder extends Seeder
{
    /** Program keahlian: kode NIS, % siswa laki-laki, mapel dasar (kelas X) & konsentrasi (XI–XII). */
    private const JURUSAN = [
        'TKJ' => ['nis' => '01', 'putra' => 75],
        'RPL' => ['nis' => '02', 'putra' => 70],
        'DKV' => ['nis' => '03', 'putra' => 50],
        'AKL' => ['nis' => '04', 'putra' => 20],
    ];

    private const MAPEL = [
        ['PAI', 'Pendidikan Agama Islam dan Budi Pekerti'],
        ['PP', 'Pendidikan Pancasila'],
        ['BIND', 'Bahasa Indonesia'],
        ['MTK', 'Matematika'],
        ['BING', 'Bahasa Inggris'],
        ['SJR', 'Sejarah'],
        ['PJOK', 'Pendidikan Jasmani, Olahraga, dan Kesehatan'],
        ['SB', 'Seni Budaya'],
        ['INF', 'Informatika'],
        ['IPAS', 'Projek Ilmu Pengetahuan Alam dan Sosial'],
        ['PKK', 'Projek Kreatif dan Kewirausahaan'],
        ['MPP', 'Mata Pelajaran Pilihan'],
        ['DDTJKT', 'Dasar-dasar Teknik Jaringan Komputer dan Telekomunikasi'],
        ['TKJ', 'Teknik Komputer dan Jaringan'],
        ['DDPPLG', 'Dasar-dasar Pengembangan Perangkat Lunak dan Gim'],
        ['RPL', 'Rekayasa Perangkat Lunak'],
        ['DDDKV', 'Dasar-dasar Desain Komunikasi Visual'],
        ['DKV', 'Desain Komunikasi Visual'],
        ['DDAKL', 'Dasar-dasar Akuntansi dan Keuangan Lembaga'],
        ['AKL', 'Akuntansi dan Keuangan Lembaga'],
    ];

    /** [nama lengkap + gelar, L/P, tahun lahir, status: pns | pppk | gtt (honorer, tanpa NIP)] */
    private const GURU = [
        ['Drs. H. Sugiyono, M.Pd.', 'L', 1968, 'pns'],
        ['Ahmad Fauzi, S.Pd.I.', 'L', 1985, 'pns'],
        ['Hj. Siti Mardiyah, S.Ag.', 'P', 1972, 'pns'],
        ['Muhammad Nur Hidayat, S.Pd.', 'L', 1994, 'gtt'],
        ['Dra. Endang Sulistyowati', 'P', 1967, 'pns'],
        ['Bambang Riyanto, S.Pd.', 'L', 1979, 'pppk'],
        ['Sri Wahyuni, S.Pd., M.Pd.', 'P', 1976, 'pns'],
        ['Dwi Astuti, S.Pd.', 'P', 1988, 'pppk'],
        ['Anisa Rahmawati, S.Pd.', 'P', 1997, 'gtt'],
        ['Agus Setiawan, S.Pd.', 'L', 1980, 'pns'],
        ['Lilik Suryani, S.Pd.', 'P', 1983, 'pppk'],
        ['Rudi Hartono, S.Si.', 'L', 1991, 'gtt'],
        ['Retno Palupi, S.Pd.', 'P', 1982, 'pns'],
        ['Yuliana Kartika Sari, S.S.', 'P', 1993, 'pppk'],
        ['Fajar Nugroho, S.Pd.', 'L', 1996, 'gtt'],
        ['Heru Purnomo, S.Pd.', 'L', 1977, 'pns'],
        ['Wahyu Hidayat, S.Or.', 'L', 1986, 'pppk'],
        ['Dedi Kurniawan, S.Pd.', 'L', 1992, 'gtt'],
        ['Rina Kusumawati, S.Sn.', 'P', 1990, 'gtt'],
        ['Eko Prasetyo, S.Kom.', 'L', 1987, 'pppk'],
        ['Nurul Hidayah, S.Pd.', 'P', 1989, 'pppk'],
        ['Tri Wulandari, S.Si.', 'P', 1995, 'gtt'],
        ['Andri Saputra, S.E.', 'L', 1988, 'pppk'],
        ['Joko Susilo, S.T.', 'L', 1981, 'pns'],
        ['Ari Wibowo, S.Kom.', 'L', 1990, 'pppk'],
        ['Rizal Fahmi, S.Kom.', 'L', 1996, 'gtt'],
        ['Dian Permatasari, S.Kom.', 'P', 1994, 'gtt'],
        ['Hendra Gunawan, S.Kom., M.Kom.', 'L', 1984, 'pns'],
        ['Bayu Aji Pamungkas, S.Kom.', 'L', 1993, 'pppk'],
        ['Lina Marlina, S.Kom.', 'P', 1995, 'gtt'],
        ['Rizky Ramadhan, S.Tr.Kom.', 'L', 1998, 'gtt'],
        ['Yogi Pratama, S.Ds.', 'L', 1992, 'pppk'],
        ['Ayu Lestari, S.Sn.', 'P', 1994, 'gtt'],
        ['Galih Mahendra, S.Ds.', 'L', 1997, 'gtt'],
        ['Sri Hartini, S.E.', 'P', 1975, 'pns'],
        ['Indah Purnamasari, S.Pd.', 'P', 1987, 'pppk'],
        ['Novi Anggraeni, S.Ak.', 'P', 1996, 'gtt'],
        ['Wiwik Handayani, S.E., Ak.', 'P', 1985, 'pppk'],
    ];

    private const AWALAN_L = ['Muhammad', 'Ahmad', 'Moh.'];

    private const DEPAN_L = ['Rizky', 'Dimas', 'Fajar', 'Bayu', 'Aditya', 'Rafi', 'Farhan', 'Daffa', 'Alif', 'Gilang', 'Yoga', 'Rangga', 'Ilham', 'Arya', 'Naufal', 'Rehan', 'Fikri', 'Hafiz', 'Bagas', 'Rendi', 'Andika', 'Galih', 'Raka', 'Satria', 'Wahyu', 'Yusuf', 'Zaki', 'Kevin', 'Reza', 'Ferdi', 'Danu', 'Rio', 'Agung', 'Rasya', 'Fadil', 'Haikal', 'Rizal', 'Bima', 'Dwi', 'Tegar', 'Krisna', 'Arif', 'Nanda', 'Syahrul', 'Fauzan', 'Iqbal', 'Hanif', 'Dani', 'Ervan', 'Alvin'];

    private const BELAKANG_L = ['Pratama', 'Saputra', 'Ramadhan', 'Firmansyah', 'Hidayat', 'Nugroho', 'Setiawan', 'Kurniawan', 'Wijaya', 'Maulana', 'Prasetyo', 'Santoso', 'Hakim', 'Putra', 'Febrian', 'Alfarizi', 'Syahputra', 'Wibowo', 'Purnomo', 'Gunawan', 'Aditama', 'Akbar', 'Fauzi', 'Rahman', 'Hermawan', 'Kusuma', 'Permana', 'Ardiansyah', 'Saputro', 'Mahendra'];

    private const AWALAN_P = ['Siti', 'Nur'];

    private const DEPAN_P = ['Aulia', 'Putri', 'Dewi', 'Anisa', 'Salsabila', 'Nabila', 'Zahra', 'Aisyah', 'Intan', 'Rahma', 'Dinda', 'Amelia', 'Citra', 'Fitri', 'Indah', 'Laila', 'Mutiara', 'Nadia', 'Ratna', 'Sekar', 'Tiara', 'Vina', 'Wulan', 'Yuni', 'Alya', 'Keisha', 'Naila', 'Shafa', 'Adinda', 'Bunga', 'Cahya', 'Dian', 'Elsa', 'Febriana', 'Gita', 'Hana', 'Ika', 'Jihan', 'Kirana', 'Lestari', 'Maya', 'Novita', 'Oktavia', 'Puspita', 'Rani', 'Sinta', 'Tasya', 'Ayu', 'Nayla', 'Zaskia'];

    private const BELAKANG_P = ['Ramadhani', 'Lestari', 'Wulandari', 'Rahmawati', 'Safitri', 'Anggraini', 'Maharani', 'Puspitasari', 'Kusumawati', 'Handayani', 'Fitriani', 'Novitasari', 'Permatasari', 'Azzahra', 'Nuraini', 'Oktaviani', 'Pratiwi', 'Saputri', 'Amalia', 'Khoirunnisa', 'Febriyanti', 'Agustina', 'Rahayu', 'Cahyani', 'Utami', 'Setyaningsih', 'Kurniasari', 'Melati', 'Nurhaliza', 'Andriani'];

    private Randomizer $acak;

    private array $namaDipakai = [];

    public function run(): void
    {
        $this->acak = new Randomizer(new Mt19937(2026));

        foreach (self::MAPEL as [$kode, $nama]) {
            Mapel::firstOrCreate(['kode' => $kode], ['nama' => $nama]);
        }

        $this->guru();
        $this->kelasDanSiswa();
    }

    private function guru(): void
    {
        $urut = 0;
        foreach (self::GURU as [$nama, $jk, $lahir, $status]) {
            // NIP ASN 18 digit: tgl lahir (8) + TMT (6) + jenis kelamin (1) + nomor urut (3).
            $tmt = $status === 'pppk' ? $this->acak->getInt(2021, 2024) : min($lahir + $this->acak->getInt(24, 30), 2019);
            $username = $status === 'gtt'
                ? strtolower(implode('_', array_slice(explode(' ', $this->tanpaGelar($nama)), 0, 2)))
                : sprintf('%d%02d%02d%d%02d%d%03d', $lahir, $this->acak->getInt(1, 12), $this->acak->getInt(1, 28), $tmt, $this->acak->getInt(1, 12), $jk === 'L' ? 1 : 2, ++$urut);

            User::firstOrCreate(['username' => $username], ['name' => $nama, 'password' => 'password', 'role' => 'guru']);
        }
    }

    private function kelasDanSiswa(): void
    {
        // Kelas X = angkatan tahun ajaran aktif, XI = tahun sebelumnya, XII = dua tahun sebelumnya.
        $ta = TahunAjaran::aktif();
        $tahunAjaran = $ta->mulai->year;

        foreach (['X' => 0, 'XI' => 1, 'XII' => 2] as $tingkat => $mundur) {
            $angkatan = ($tahunAjaran - $mundur) % 100;
            foreach (self::JURUSAN as $jurusan => $cfg) {
                $urut = 0;
                foreach ([1, 2] as $rombel) {
                    $kelas = Kelas::firstOrCreate(['tahun_ajaran_id' => $ta->id, 'nama' => "{$tingkat} {$jurusan} {$rombel}"]);
                    if ($terisi = $kelas->siswa()->count()) {
                        $urut += $terisi; // dijalankan ulang: kelas yang sudah berisi dilewati

                        continue;
                    }

                    $baris = [];
                    for ($i = 0, $jumlah = $this->acak->getInt(30, 36); $i < $jumlah; $i++) {
                        $jk = $this->acak->getInt(1, 100) <= $cfg['putra'] ? 'L' : 'P';
                        $baris[] = [
                            'nis' => sprintf('%02d%s%03d', $angkatan, $cfg['nis'], ++$urut),
                            'nama' => $this->namaSiswa($jk),
                            'jenis_kelamin' => $jk,
                            'kelas_id' => $kelas->id,
                            'aktif' => $this->acak->getInt(1, 100) > 1, // ±1% sudah pindah sekolah
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                    Siswa::insertOrIgnore($baris);
                }
            }
        }
    }

    /** Nama siswa unik: [awalan] depan [tengah] belakang, mis. "Muhammad Rizky Pratama", "Aulia Putri Ramadhani". */
    private function namaSiswa(string $jk): string
    {
        [$awalan, $depan, $belakang, $peluangAwalan] = $jk === 'L'
            ? [self::AWALAN_L, self::DEPAN_L, self::BELAKANG_L, 25]
            : [self::AWALAN_P, self::DEPAN_P, self::BELAKANG_P, 12];

        do {
            $kata = [];
            if ($this->acak->getInt(1, 100) <= $peluangAwalan) {
                $kata[] = $this->pilih($awalan);
            }
            $kata[] = $this->pilih($depan);
            if (count($kata) === 1 && $this->acak->getInt(1, 100) <= 35) {
                $kata[] = $this->pilih($depan);
            }
            $kata[] = $this->pilih($belakang);
            $kata = array_unique($kata);
            $nama = implode(' ', $kata);
        } while (count($kata) < 2 || isset($this->namaDipakai[$nama]));

        $this->namaDipakai[$nama] = true;

        return $nama;
    }

    private function pilih(array $daftar): string
    {
        return $daftar[$this->acak->pickArrayKeys($daftar, 1)[0]];
    }

    private function tanpaGelar(string $nama): string
    {
        return trim(preg_replace('/^((Drs?|Dra|Hj?)\.\s*)+/', '', explode(',', $nama)[0]));
    }
}

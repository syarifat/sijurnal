<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbsensiSiswa extends Model
{
    protected $table = 'absensi_siswa';

    public $timestamps = false;

    protected $fillable = ['siswa_id', 'kelas_id', 'status', 'keterangan'];

    protected static function booted(): void
    {
        // Kelas siswa saat absen (snapshot); diisi otomatis bila pemanggil tidak menyertakannya.
        static::creating(fn (self $d) => $d->kelas_id ??= Siswa::whereKey($d->siswa_id)->value('kelas_id'));
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }
}

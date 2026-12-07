<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $table = 'siswa';

    protected $fillable = ['nis', 'nama', 'jenis_kelamin', 'kelas_id', 'aktif'];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }
}

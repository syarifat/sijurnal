<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jurnal extends Model
{
    protected $table = 'jurnal';

    protected $fillable = ['materi', 'kegiatan', 'catatan'];

    public function indikator()
    {
        return $this->belongsToMany(Indikator::class, 'indikator_jurnal', 'jurnal_id', 'indikator_alat_ajar_id');
    }
}

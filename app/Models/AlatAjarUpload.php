<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlatAjarUpload extends Model
{
    protected $table = 'alat_ajar_upload';

    protected $fillable = ['alat_ajar_id', 'guru_id', 'path', 'nama_file', 'ukuran'];

    public function alatAjar()
    {
        return $this->belongsTo(AlatAjar::class);
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function ukuranLabel(): string
    {
        return $this->ukuran >= 1048576 ? number_format($this->ukuran / 1048576, 1, ',', '.').' MB' : max(1, round($this->ukuran / 1024)).' KB';
    }
}

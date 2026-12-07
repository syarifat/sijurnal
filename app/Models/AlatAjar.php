<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Dokumen yang wajib diupload setiap guru pada satu tahun ajaran. */
class AlatAjar extends Model
{
    public const BERLAKU = ['setahun' => 'Setahun', 'ganjil' => 'Semester Ganjil', 'genap' => 'Semester Genap'];

    /** Ekstensi file yang boleh diupload dan batas ukurannya (MB). */
    public const EKSTENSI = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'zip', 'jpg', 'jpeg', 'png'];

    public const MAKS_MB = 50;

    protected $table = 'alat_ajar';

    protected $fillable = ['tahun_ajaran_id', 'nama', 'keterangan', 'berlaku', 'batas'];

    protected function casts(): array
    {
        return ['batas' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $a) => $a->tahun_ajaran_id ??= TahunAjaran::idAktif());
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function upload()
    {
        return $this->hasMany(AlatAjarUpload::class);
    }

    /** Disk penyimpanan file: R2 di produksi (ALAT_AJAR_DISK=r2), disk lokal saat development. */
    public static function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return \Illuminate\Support\Facades\Storage::disk(config('filesystems.alat_ajar'));
    }
}

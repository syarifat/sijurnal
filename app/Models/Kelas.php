<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['nama', 'tahun_ajaran_id'];

    protected static function booted(): void
    {
        // Kelas baru (master, import, seeder) masuk tahun ajaran aktif bila tidak ditentukan.
        static::creating(fn (self $kelas) => $kelas->tahun_ajaran_id ??= TahunAjaran::idAktif());
    }

    public function siswa()
    {
        return $this->hasMany(Siswa::class);
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function scopeAktif($query): void
    {
        $query->where('tahun_ajaran_id', TahunAjaran::idAktif());
    }

    /** Opsi select: kelas tahun ajaran aktif dulu, kelas tahun lain diberi label tahunnya (nama kelas berulang tiap tahun). */
    public static function opsi(): array
    {
        $aktif = TahunAjaran::idAktif();

        return static::query()
            ->join('tahun_ajaran', 'tahun_ajaran.id', '=', 'kelas.tahun_ajaran_id')
            ->orderByRaw('kelas.tahun_ajaran_id = ? desc', [$aktif])->orderByDesc('tahun_ajaran.mulai')->orderBy('kelas.nama')
            ->get(['kelas.id', 'kelas.nama', 'kelas.tahun_ajaran_id', 'tahun_ajaran.nama as tahun'])
            ->mapWithKeys(fn ($k) => [$k->id => (int) $k->tahun_ajaran_id === $aktif ? $k->nama : "{$k->nama} ({$k->tahun})"])
            ->all();
    }
}

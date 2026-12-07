<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    public const STATUS = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'];

    protected $table = 'absensi';

    protected $fillable = ['guru_id', 'mapel_id', 'tanggal', 'jam_dari', 'jam_sampai', 'updated_by'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    public function kelas()
    {
        return $this->belongsToMany(Kelas::class, 'absensi_kelas');
    }

    public function detail()
    {
        return $this->hasMany(AbsensiSiswa::class);
    }

    public function jurnal()
    {
        return $this->hasOne(Jurnal::class);
    }

    public function jamLabel(): string
    {
        return $this->jam_dari === $this->jam_sampai ? "Jam ke-{$this->jam_dari}" : "Jam ke-{$this->jam_dari}–{$this->jam_sampai}";
    }

    /**
     * Sesi lain di tanggal yang sama dengan jam beririsan yang memakai salah satu kelas ini,
     * atau milik guru yang sama (guru tidak bisa mengajar di dua tempat sekaligus).
     */
    public static function bentrok(array $kelasIds, int $guruId, string $tanggal, int $dari, int $sampai, ?int $kecuali = null): Collection
    {
        return static::with(['guru', 'mapel', 'kelas'])
            ->whereDate('tanggal', $tanggal)
            ->where('jam_dari', '<=', $sampai)
            ->where('jam_sampai', '>=', $dari)
            ->where(fn ($q) => $q->where('guru_id', $guruId)
                ->orWhereHas('kelas', fn ($k) => $k->whereIn('kelas.id', $kelasIds)))
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))
            ->get();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class TahunAjaran extends Model
{
    public const SEMESTER = ['ganjil' => 'Ganjil', 'genap' => 'Genap'];

    protected $table = 'tahun_ajaran';

    protected $fillable = ['nama', 'mulai', 'mulai_genap', 'selesai', 'aktif'];

    protected $attributes = ['aktif' => false];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'mulai_genap' => 'date', 'selesai' => 'date'];
    }

    protected static function booted(): void
    {
        // Hanya satu tahun ajaran aktif.
        static::saved(function (self $ta) {
            if ($ta->aktif) {
                static::whereKeyNot($ta->id)->where('aktif', true)->update(['aktif' => false]);
            }
        });
    }

    /** Tahun ajaran aktif; bila admin belum menandai satu pun, tahun ajaran terbaru. */
    public static function aktif(): ?self
    {
        return static::where('aktif', true)->first() ?? static::latest('mulai')->first();
    }

    public static function idAktif(): ?int
    {
        return static::aktif()?->id;
    }

    /** Opsi select master: terbaru di atas. */
    public static function opsi(): array
    {
        return static::orderByDesc('mulai')->pluck('nama', 'id')->all();
    }

    public function kelas()
    {
        return $this->hasMany(Kelas::class);
    }

    public function semester(?Carbon $tanggal = null): string
    {
        return ($tanggal ?? today())->lt($this->mulai_genap) ? 'ganjil' : 'genap';
    }

    /** [dari, sampai] untuk 'ganjil', 'genap', atau setahun penuh. */
    public function rentang(string $periode): array
    {
        [$dari, $sampai] = match ($periode) {
            'ganjil' => [$this->mulai, $this->mulai_genap->copy()->subDay()],
            'genap' => [$this->mulai_genap, $this->selesai],
            default => [$this->mulai, $this->selesai],
        };

        return [$dari->toDateString(), $sampai->toDateString()];
    }
}

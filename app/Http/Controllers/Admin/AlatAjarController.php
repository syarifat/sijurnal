<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlatAjar;
use App\Models\TahunAjaran;

class AlatAjarController extends Controller
{
    /** Salin daftar alat ajar tahun ajaran sebelumnya ke tahun aktif (nama yang sudah ada dilewati, batas digeser setahun). */
    public function salin()
    {
        $ta = TahunAjaran::aktif();
        $lalu = $ta ? TahunAjaran::whereDate('mulai', '<', $ta->mulai->toDateString())->orderByDesc('mulai')->first() : null;
        if (! $lalu) {
            return back()->with('error', 'Tidak ada tahun ajaran sebelum tahun aktif untuk disalin.');
        }

        $baru = AlatAjar::where('tahun_ajaran_id', $lalu->id)->orderBy('id')->get()
            ->filter(fn ($a) => AlatAjar::firstOrCreate(
                ['tahun_ajaran_id' => $ta->id, 'nama' => $a->nama],
                ['keterangan' => $a->keterangan, 'berlaku' => $a->berlaku, 'batas' => $a->batas?->addYear()],
            )->wasRecentlyCreated)->count();

        return redirect()->route('master.index', 'alat')->with('success', "{$baru} alat ajar disalin dari {$lalu->nama} ke {$ta->nama}.");
    }
}

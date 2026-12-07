<?php

namespace App\Http\Controllers;

use App\Models\AlatAjar;
use App\Models\AlatAjarUpload;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\Mime\MimeTypes;

/**
 * Guru mengupload dokumen alat ajar tahun ajaran aktif. File dikirim langsung dari browser ke penyimpanan
 * (R2) lewat URL bertanda tangan, karena Vercel membatasi request ±4,5 MB:
 * 1) POST url → server memberi URL upload + key, 2) browser PUT file ke URL itu, 3) POST simpan → server mencatat.
 */
class AlatAjarController extends Controller
{
    public function index(Request $request)
    {
        $ta = TahunAjaran::aktif();
        $alatList = AlatAjar::where('tahun_ajaran_id', $ta?->id)->orderBy('id')->get();
        $upload = AlatAjarUpload::where('guru_id', $request->user()->id)->whereIn('alat_ajar_id', $alatList->pluck('id'))->get()->keyBy('alat_ajar_id');

        return view('alat-ajar.index', compact('ta', 'alatList', 'upload'));
    }

    public function url(Request $request, AlatAjar $alatAjar)
    {
        $this->pastikanTahunAktif($alatAjar);
        $data = $request->validate($this->aturanFile() + ['ukuran' => 'required|integer|min:1|max:'.(AlatAjar::MAKS_MB * 1048576)],
            ['ukuran.max' => 'Ukuran file maksimal '.AlatAjar::MAKS_MB.' MB.']);

        $ext = strtolower(pathinfo($data['nama_file'], PATHINFO_EXTENSION));
        $key = $this->folder($alatAjar, $request).Str::random(40).'.'.$ext;
        $upload = AlatAjar::disk()->temporaryUploadUrl($key, now()->addMinutes(30), ['ContentType' => $this->mime($ext)]);

        return response()->json([
            'url' => $upload['url'],
            // Header Host diatur browser sendiri; sisanya (Content-Type) wajib dikirim sama persis.
            'headers' => collect($upload['headers'])->except(['host', 'Host'])->map(fn ($v) => is_array($v) ? $v[0] : $v)->all() + ['Content-Type' => $this->mime($ext)],
            'key' => $key,
        ]);
    }

    public function simpan(Request $request, AlatAjar $alatAjar)
    {
        $this->pastikanTahunAktif($alatAjar);
        $folder = $this->folder($alatAjar, $request);
        $data = $request->validate($this->aturanFile() + [
            // Key harus yang dibuat server untuk guru dan alat ajar ini.
            'key' => ['required', 'string', 'regex:/^'.preg_quote($folder, '/').'[A-Za-z0-9]{40}\.('.implode('|', AlatAjar::EKSTENSI).')$/'],
        ]);
        $disk = AlatAjar::disk();
        abort_unless($disk->exists($data['key']), 422, 'File belum terupload. Coba lagi.');

        $lama = AlatAjarUpload::where(['alat_ajar_id' => $alatAjar->id, 'guru_id' => $request->user()->id])->first();
        AlatAjarUpload::updateOrCreate(
            ['alat_ajar_id' => $alatAjar->id, 'guru_id' => $request->user()->id],
            ['path' => $data['key'], 'nama_file' => $data['nama_file'], 'ukuran' => $disk->size($data['key'])],
        );
        if ($lama && $lama->path !== $data['key']) {
            $disk->delete($lama->path);
        }

        session()->flash('success', "{$alatAjar->nama} berhasil diupload.");

        return response()->json(['ok' => true]);
    }

    /** Unduh lewat link sementara (bucket privat). Admin boleh semua file, guru hanya miliknya. */
    public function unduh(Request $request, AlatAjarUpload $upload)
    {
        abort_unless($request->user()->isAdmin() || (int) $upload->guru_id === $request->user()->id, 403);
        $disposition = HeaderUtils::makeDisposition('attachment', $upload->nama_file, Str::ascii($upload->nama_file) ?: 'file');

        return redirect()->away(AlatAjar::disk()->temporaryUrl($upload->path, now()->addMinutes(5), ['ResponseContentDisposition' => $disposition]));
    }

    private function aturanFile(): array
    {
        return ['nama_file' => ['required', 'string', 'max:255', 'regex:/\.('.implode('|', AlatAjar::EKSTENSI).')$/i']];
    }

    private function folder(AlatAjar $alatAjar, Request $request): string
    {
        return "alat-ajar/{$alatAjar->tahun_ajaran_id}/{$alatAjar->id}/{$request->user()->id}/";
    }

    private function mime(string $ext): string
    {
        return MimeTypes::getDefault()->getMimeTypes($ext)[0] ?? 'application/octet-stream';
    }

    private function pastikanTahunAktif(AlatAjar $alatAjar): void
    {
        abort_unless((int) $alatAjar->tahun_ajaran_id === TahunAjaran::idAktif(), 403, 'Alat ajar ini bukan untuk tahun ajaran aktif.');
    }
}

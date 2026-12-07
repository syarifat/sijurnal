<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\Admin\AlatAjarController as AdminAlatAjarController;
use App\Http\Controllers\Admin\ImportSiswaController;
use App\Http\Controllers\Admin\KenaikanKelasController;
use App\Http\Controllers\Admin\MasterController;
use App\Http\Controllers\Admin\RekapController;
use App\Http\Controllers\AlatAjarController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\PasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Riwayat absensi: guru melihat miliknya, admin melihat semua.
    Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
    Route::get('/absensi/{absensi}', [AbsensiController::class, 'show'])->whereNumber('absensi')->name('absensi.show');
    Route::delete('/absensi/{absensi}', [AbsensiController::class, 'destroy'])->name('absensi.destroy');
    Route::get('/alat-ajar/unduh/{upload}', [AlatAjarController::class, 'unduh'])->name('alat-ajar.unduh');

    Route::middleware('role:guru')->group(function () {
        Route::get('/absensi/baru', [AbsensiController::class, 'create'])->name('absensi.create');
        Route::post('/absensi', [AbsensiController::class, 'store'])->name('absensi.store');
        Route::get('/absensi/{absensi}/edit', [AbsensiController::class, 'edit'])->name('absensi.edit');
        Route::put('/absensi/{absensi}', [AbsensiController::class, 'update'])->name('absensi.update');

        Route::get('/jurnal', [JurnalController::class, 'index'])->name('jurnal.index');
        Route::get('/absensi/{absensi}/jurnal', [JurnalController::class, 'edit'])->name('jurnal.edit');
        Route::put('/absensi/{absensi}/jurnal', [JurnalController::class, 'update'])->name('jurnal.update');

        Route::get('/alat-ajar', [AlatAjarController::class, 'index'])->name('alat-ajar.index');
        Route::post('/alat-ajar/{alatAjar}/url', [AlatAjarController::class, 'url'])->middleware('throttle:30,1')->name('alat-ajar.url');
        Route::post('/alat-ajar/{alatAjar}', [AlatAjarController::class, 'simpan'])->name('alat-ajar.simpan');
    });

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('siswa/import', [ImportSiswaController::class, 'create'])->name('siswa.import');
        Route::get('siswa/import/template', [ImportSiswaController::class, 'template'])->name('siswa.import.template');
        Route::post('siswa/import', [ImportSiswaController::class, 'store'])->name('siswa.import.store');

        Route::get('naik-kelas', [KenaikanKelasController::class, 'create'])->name('naik-kelas.create');
        Route::post('naik-kelas', [KenaikanKelasController::class, 'store'])->name('naik-kelas.store');
        Route::post('alat/salin', [AdminAlatAjarController::class, 'salin'])->name('alat-ajar.salin');

        Route::get('rekap/kehadiran', [RekapController::class, 'kehadiran'])->name('rekap.kehadiran');
        Route::get('rekap/jurnal', [RekapController::class, 'jurnal'])->name('rekap.jurnal');
        Route::get('rekap/alat-ajar', [RekapController::class, 'alatAjar'])->name('rekap.alat-ajar');
    });

    Route::middleware('role:admin')->prefix('admin')->name('master.')->controller(MasterController::class)
        ->where(['resource' => implode('|', array_keys(MasterController::RESOURCES)), 'id' => '[0-9]+'])
        ->group(function () {
            Route::get('{resource}', 'index')->name('index');
            Route::get('{resource}/tambah', 'create')->name('create');
            Route::post('{resource}', 'store')->name('store');
            Route::get('{resource}/{id}/edit', 'edit')->name('edit');
            Route::put('{resource}/{id}', 'update')->name('update');
            Route::delete('{resource}/{id}', 'destroy')->name('destroy');
        });
});

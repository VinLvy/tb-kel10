<?php

use App\Http\Controllers\Kasus\BeritaController;
use App\Http\Controllers\Kasus\PublikBeritaController;
use Illuminate\Support\Facades\Route;

// Status sesi ringan untuk menyelaraskan tampilan navbar pada halaman publik ber-cache
Route::middleware('web')->get('/berita/status-sesi', [PublikBeritaController::class, 'statusSesi'])
    ->name('kasus.sesi.status');

// Halaman redaksi ber-login (sesi + CSRF, tidak pernah di-cache)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/berita/kelola', [BeritaController::class, 'kelola'])
        ->name('kasus.berita.kelola');
    Route::post('/berita', [BeritaController::class, 'simpan'])
        ->name('kasus.berita.simpan');
    Route::get('/berita/{berita}/edit', [BeritaController::class, 'edit'])
        ->whereNumber('berita')
        ->name('kasus.berita.edit');
    Route::put('/berita/{berita}', [BeritaController::class, 'perbarui'])
        ->whereNumber('berita')
        ->name('kasus.berita.perbarui');
    Route::delete('/berita/{berita}', [BeritaController::class, 'hapus'])
        ->whereNumber('berita')
        ->name('kasus.berita.hapus');
});

// Halaman publik baca-saja (tanpa sesi/cookie, boleh di-cache Nginx 60 detik)
Route::middleware('publik')->group(function () {
    Route::get('/berita', [PublikBeritaController::class, 'daftar'])
        ->name('kasus.berita.daftar');
    Route::get('/berita/{berita}/foto', [PublikBeritaController::class, 'foto'])
        ->whereNumber('berita')
        ->name('kasus.berita.foto');
    Route::get('/berita/{berita:slug}', [PublikBeritaController::class, 'detail'])
        ->name('kasus.berita.detail');
});

// JSON API untuk curl, k6, dan uji fungsional
Route::middleware('api')->prefix('api')->group(function () {
    Route::get('/berita', [PublikBeritaController::class, 'apiDaftar'])
        ->name('kasus.api.berita.daftar');
    Route::get('/berita/{berita}', [PublikBeritaController::class, 'apiDetail'])
        ->whereNumber('berita')
        ->name('kasus.api.berita.detail');
});

<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\SiswaBaruController;
use App\Http\Controllers\PelanggaranController;
use App\Http\Controllers\SuratPeringatanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\KenaikanKelasController;
use App\Http\Controllers\WordExportController;

// Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('forgot-password');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('reset-password');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Protected App Routes
Route::middleware('auth')->group(function () {
    Route::post('/export/word', [WordExportController::class, 'export'])->name('export.word');
    Route::get('/', [BerandaController::class, 'index'])->name('beranda');

    // Data Siswa
    Route::prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/', [SiswaController::class, 'index'])->name('index');
        Route::get('/baru', [SiswaBaruController::class, 'index'])->name('baru.index');
        Route::get('/baru/unduh-template', [SiswaBaruController::class, 'unduhTemplate'])->name('baru.unduh-template');
        Route::post('/baru/unggah', [SiswaBaruController::class, 'unggah'])->name('baru.unggah');
        Route::post('/baru/simpan', [SiswaBaruController::class, 'simpan'])->name('baru.simpan');
        Route::get('/tambah', [SiswaController::class, 'create'])->name('create');
        Route::post('/', [SiswaController::class, 'store'])->name('store');
        Route::get('/{id}', [SiswaController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [SiswaController::class, 'edit'])->name('edit');
        Route::put('/{id}', [SiswaController::class, 'update'])->name('update');
        Route::delete('/{id}', [SiswaController::class, 'destroy'])->name('destroy');
    });

    // Data Pelanggaran
    Route::prefix('pelanggaran')->name('pelanggaran.')->group(function () {
        Route::get('/', [PelanggaranController::class, 'index'])->name('index');
        Route::post('/jenis', [PelanggaranController::class, 'storeJenis'])->name('jenis.store');
        Route::get('/jenis/{id}/edit', [PelanggaranController::class, 'editJenis'])->name('jenis.edit');
        Route::put('/jenis/{id}', [PelanggaranController::class, 'updateJenis'])->name('jenis.update');
        Route::delete('/jenis/{id}', [PelanggaranController::class, 'destroyJenis'])->name('jenis.destroy');

        Route::get('/riwayat', [PelanggaranController::class, 'riwayat'])->name('riwayat');
        Route::post('/riwayat', [PelanggaranController::class, 'storeRiwayat'])->name('riwayat.store');
        Route::delete('/riwayat/{id}', [PelanggaranController::class, 'destroyRiwayat'])->name('riwayat.destroy');

        Route::get('/tambah', [PelanggaranController::class, 'tambah'])->name('tambah');
        Route::get('/siswa-by-kelas', [PelanggaranController::class, 'siswaByKelas'])->name('siswa-by-kelas');
    });

    // Surat Peringatan
    Route::prefix('surat-peringatan')->name('surat-peringatan.')->group(function () {
        Route::get('/', [SuratPeringatanController::class, 'index'])->name('index');
        Route::post('/', [SuratPeringatanController::class, 'store'])->name('store');
        Route::get('/riwayat', function (Request $request) {
            return redirect()->route('surat-peringatan.index', $request->query());
        })->name('riwayat');
        Route::get('/siswa/{siswaId}/cetak', [SuratPeringatanController::class, 'cetakKandidat'])->name('cetak-kandidat');
        Route::get('/{id}/cetak', [SuratPeringatanController::class, 'cetak'])->name('cetak');
    });

    // Laporan
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/pelanggaran', [LaporanController::class, 'pelanggaran'])->name('pelanggaran');
        Route::get('/poin', [LaporanController::class, 'poin'])->name('poin');
        Route::get('/surat', [LaporanController::class, 'surat'])->name('surat');
    });

    // Pengaturan
    Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::get('/tahun-ajaran', [PengaturanController::class, 'tahunAjaran'])->name('tahun-ajaran');
        Route::post('/tahun-ajaran', [PengaturanController::class, 'storeTahun'])->name('tahun-ajaran.store');
        Route::post('/tahun-ajaran/{id}/aktif', [PengaturanController::class, 'setTahunAktif'])->name('tahun-ajaran.aktif');

        Route::get('/batas-sp', [PengaturanController::class, 'batasSp'])->name('batas-sp');
        Route::post('/batas-sp', [PengaturanController::class, 'updateBatasSp'])->name('batas-sp.update');

        Route::get('/kelas', [PengaturanController::class, 'kelas'])->name('kelas');
        Route::post('/kelas', [PengaturanController::class, 'storeKelas'])->name('kelas.store');
        Route::put('/kelas/{id}', [PengaturanController::class, 'updateKelas'])->name('kelas.update');
        Route::get('/kelas/{id}/export', [PengaturanController::class, 'exportKelas'])->name('kelas.export');

        Route::get('/pengguna', [PengaturanController::class, 'pengguna'])->name('pengguna');
        Route::post('/pengguna', [PengaturanController::class, 'storePengguna'])->name('pengguna.store');
        Route::put('/pengguna/{id}', [PengaturanController::class, 'updatePengguna'])->name('pengguna.update');
        Route::delete('/pengguna/{id}', [PengaturanController::class, 'destroyPengguna'])->name('pengguna.destroy');
    });

    // Kenaikan Kelas
    Route::get('/kenaikan-kelas', [KenaikanKelasController::class, 'index'])->name('kenaikan-kelas.index');
    Route::get('/kenaikan-kelas/unduh-template', [KenaikanKelasController::class, 'unduhTemplate'])->name('kenaikan-kelas.unduh-template');
    Route::post('/kenaikan-kelas/unggah', [KenaikanKelasController::class, 'unggah'])->name('kenaikan-kelas.unggah');
    Route::post('/kenaikan-kelas/terapkan', [KenaikanKelasController::class, 'terapkan'])->name('kenaikan-kelas.terapkan');
});

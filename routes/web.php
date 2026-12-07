<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\RabController;
use App\Http\Controllers\RegistrasiController;
use App\Http\Controllers\ReimbursementController;
use App\Http\Controllers\SponsorController;
use App\Livewire\Akun\Saya as AkunSaya;
use App\Livewire\DasborCabang;
use App\Livewire\Laporan\Halaman as LaporanHalaman;
use App\Livewire\Master\DataKegiatan;
use App\Livewire\Master\DataVendor;
use App\Livewire\Master\Kategori as MasterKategori;
use App\Livewire\Pengguna\Kelola as PenggunaKelola;
use App\Livewire\Reimbursement\Ajukan as ReimbursementAjukan;
use App\Livewire\Sponsor\Penerimaan as SponsorPenerimaan;
use App\Livewire\DasborUtama;
use App\Livewire\Pengeluaran\Catat as PengeluaranCatat;
use App\Livewire\Rab\Daftar as RabDaftar;
use App\Livewire\Rab\Detail as RabDetail;
use App\Livewire\Rab\Susun as RabSusun;
use App\Livewire\Reimbursement\Daftar as ReimbursementDaftar;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'formMasuk'])->name('login');
    Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:5,1')->name('login.proses');

    Route::get('/daftar', [RegistrasiController::class, 'formDaftar'])->name('registrasi');
    Route::post('/daftar', [RegistrasiController::class, 'daftar'])->middleware('throttle:5,10')->name('registrasi.proses');
});

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');

    // Beranda: dasbor sesuai peran (Utama murni -> dasbor Utama; selainnya -> dasbor Cabang).
    Route::get('/', function () {
        $user = auth()->user();

        return redirect()->route($user->isUtama() && ! $user->isCabang() ? 'dasbor.utama' : 'dasbor.cabang');
    })->name('beranda');

    // Halaman antarmuka (Tahap 3). Titik akhir JSON di bawahnya dipakai klien fetch/Alpine.
    Route::get('/akun', AkunSaya::class)->name('akun.saya');

    // Data induk: dikelola Cabang maupun Utama (Gate "kelola-master" menjadi penjaga kedua di komponen dan service).
    Route::middleware('role:Cabang|Utama')->prefix('master')->name('master.')->group(function () {
        Route::get('/kegiatan', DataKegiatan::class)->name('kegiatan');
        Route::get('/kategori', MasterKategori::class)->name('kategori');
        Route::get('/vendor', DataVendor::class)->name('vendor');
    });
    Route::get('/anggaran', RabDaftar::class)->name('rab.daftar');
    Route::get('/reimbursement/daftar', ReimbursementDaftar::class)->name('reimbursement.daftar');

    // Dibaca kedua peran (Policy menyaring per peran).
    Route::get('/anggaran/{rab}', RabDetail::class)->whereNumber('rab')->name('rab.detail');

    Route::get('/rab', [RabController::class, 'index'])->name('rab.index');
    Route::get('/rab/{rab}', [RabController::class, 'show'])->name('rab.show');
    Route::get('/reimbursement', [ReimbursementController::class, 'index'])->name('reimbursement.index');
    Route::get('/reimbursement/{reimbursement}/bukti/{rab}/{noRincian}', [ReimbursementController::class, 'bukti'])
        ->whereNumber(['reimbursement', 'rab', 'noRincian'])->name('reimbursement.bukti');

    // Cabang: menyusun RAB, mencatat pengeluaran/invoice, mengajukan reimbursement.
    Route::middleware('role:Cabang')->group(function () {
        Route::get('/dasbor/cabang', DasborCabang::class)->name('dasbor.cabang');
        Route::get('/anggaran/susun', RabSusun::class)->name('rab.susun');
        Route::get('/anggaran/{rab}/ubah', RabSusun::class)->whereNumber('rab')->name('rab.ubah');
        Route::get('/pengeluaran/catat', PengeluaranCatat::class)->name('pengeluaran.catat');
        Route::get('/reimbursement/ajukan', ReimbursementAjukan::class)->name('reimbursement.ajukan');
        Route::get('/invoice/input', [InvoiceController::class, 'input'])->name('invoice.input');

        Route::post('/rab', [RabController::class, 'store'])->name('rab.store');
        Route::put('/rab/{rab}', [RabController::class, 'update'])->name('rab.update');
        Route::post('/rab/{rab}/revisi', [RabController::class, 'revisi'])->name('rab.revisi');
        Route::post('/rab/{rab}/ajukan', [RabController::class, 'ajukan'])->name('rab.ajukan');

        Route::post('/pengeluaran', [PengeluaranController::class, 'store'])->name('pengeluaran.store');

        Route::post('/invoice/verifikasi', [InvoiceController::class, 'verifikasi'])->name('invoice.verifikasi');
        Route::post('/invoice', [InvoiceController::class, 'store'])->name('invoice.store');

        Route::post('/reimbursement', [ReimbursementController::class, 'store'])->name('reimbursement.store');
    });

    // Utama: memutuskan RAB/reimbursement, mencairkan dana, dana sponsor, laporan.
    Route::middleware('role:Utama')->group(function () {
        Route::get('/dasbor/utama', DasborUtama::class)->name('dasbor.utama');
        Route::get('/sponsor', SponsorPenerimaan::class)->name('sponsor.halaman');
        Route::get('/laporan', LaporanHalaman::class)->name('laporan.halaman');
        Route::get('/pengguna', PenggunaKelola::class)->name('pengguna.kelola');

        Route::post('/rab/{rab}/putuskan', [RabController::class, 'putuskan'])->name('rab.putuskan');

        Route::post('/reimbursement/{reimbursement}/putuskan', [ReimbursementController::class, 'putuskan'])->name('reimbursement.putuskan');
        Route::post('/reimbursement/{reimbursement}/cairkan', [ReimbursementController::class, 'cairkan'])->name('reimbursement.cairkan');

        Route::post('/sponsor/penerimaan', [SponsorController::class, 'terima'])->name('sponsor.terima');
        Route::get('/sponsor/kegiatan/{kegiatan}/pengakuan', [SponsorController::class, 'pengakuan'])->name('sponsor.pengakuan');

        Route::post('/laporan', [LaporanController::class, 'buat'])->name('laporan.buat');
        Route::get('/laporan/{token}', [LaporanController::class, 'status'])->whereUuid('token')->name('laporan.status');
        Route::get('/laporan/{token}/hasil', [LaporanController::class, 'hasil'])->whereUuid('token')->name('laporan.hasil');
        Route::get('/laporan/{token}/unduh/{format}', [LaporanController::class, 'unduh'])->whereUuid('token')->whereIn('format', ['xlsx', 'pdf'])->name('laporan.unduh');
    });
});

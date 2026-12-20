<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MasyarakatController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\AdminController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/registrasi', [MasyarakatController::class, 'index'])->name('masyarakat.index');
Route::post('/registrasi', [MasyarakatController::class, 'store'])->name('masyarakat.store');

// Route Login
Route::get('/login', [MasyarakatController::class, 'showLogin'])->name('login');
Route::post('/login', [MasyarakatController::class, 'login'])->name('login.process');
Route::post('/logout', [MasyarakatController::class, 'logout'])->name('logout');

// Halaman masyarakat (hanya bisa diakses jika sudah login session)
Route::middleware(['checkMasyarakatSession'])->group(function () {
    Route::get('/lapor-sampah', [LaporanController::class, 'index'])->name('lapor.index');
    Route::post('/lapor-sampah', [LaporanController::class, 'store'])->name('lapor.store');
    Route::get('/riwayat-laporan', [LaporanController::class, 'history'])->name('lapor.history');
});

// Halaman admin
Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
Route::get('/admin/peta-laporan', [AdminController::class, 'peta'])->name('admin.peta');
Route::get('/admin/perhitungan-vikor', [AdminController::class, 'vikor'])->name('admin.vikor');
Route::get('/admin/perhitungan-wp', [AdminController::class, 'wp'])->name('admin.wp');
Route::get('/admin/perbandingan-metode', [AdminController::class, 'perbandingan'])->name('admin.perbandingan');

// Pertemuan IV: detail (JSON) dan update status
Route::get('/admin/laporan/detail/{id}', [AdminController::class, 'detailLaporan'])->name('admin.laporan.detail');
Route::post('/admin/laporan/update-status/{id}', [AdminController::class, 'updateStatus'])->name('admin.laporan.status');

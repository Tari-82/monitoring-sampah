<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MasyarakatController;
use App\Http\Controllers\LaporanController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/registrasi', [MasyarakatController::class, 'index'])->name('masyarakat.index');
Route::post('/registrasi', [MasyarakatController::class, 'store'])->name('masyarakat.store');

// Route Login
Route::get('/login', [MasyarakatController::class, 'showLogin'])->name('login');
Route::post('/login', [MasyarakatController::class, 'login'])->name('login.process');
Route::post('/logout', [MasyarakatController::class, 'logout'])->name('logout');

// Halaman lapor sampah (hanya bisa diakses jika sudah login session)
Route::middleware(['checkMasyarakatSession'])->group(function () {
    // Halaman form lapor
    Route::get('/lapor-sampah', [LaporanController::class, 'index'])->name('lapor.index');

    // Proses simpan laporan
    Route::post('/lapor-sampah', [LaporanController::class, 'store'])->name('lapor.store');
});

<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\PencairanController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\SandiController;
use App\Http\Controllers\SetoranController;
use Illuminate\Support\Facades\Route;

// ===== Halaman Publik & UI Prototipe =====
Route::get('/', function () {
    return view('bss');
});

Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login']);
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

Route::get('/daftar', [PendaftaranController::class, 'showForm']);
Route::post('/daftar', [PendaftaranController::class, 'store']);

Route::get('/{page}', function () {
    return view('bss');
})->whereIn('page', ['cara-daftar', 'profil', 'harga-acuan', 'kontak']);

// ===== Operasi Backend Terintegrasi =====
Route::middleware('auth')->group(function () {
    // Pendaftaran (Bendahara)
    Route::post('/pendaftaran/{id}/verifikasi', [PendaftaranController::class, 'verify']);
    Route::post('/pendaftaran/{id}/tolak', [PendaftaranController::class, 'reject']);

    // Setoran Sampah (Petugas)
    Route::post('/setoran/simpan', [SetoranController::class, 'store']);
    Route::post('/setoran/{id}/void', [SetoranController::class, 'void']);

    // Pencairan Saldo (Nasabah & Bendahara)
    Route::post('/pencairan/ajukan', [PencairanController::class, 'store']);
    Route::post('/pencairan/{id}/setujui', [PencairanController::class, 'approve']);
    Route::post('/pencairan/{id}/tolak', [PencairanController::class, 'reject']);
    Route::post('/pencairan/{id}/selesai', [PencairanController::class, 'selesai']);

    // Kas BSS (Bendahara)
    Route::post('/kas/simpan', [KasController::class, 'store']);
    Route::put('/kas/{id}', [KasController::class, 'update']);
    Route::delete('/kas/{id}', [KasController::class, 'destroy']);

    // Sandi Sampah (Admin)
    Route::post('/sandi/simpan', [SandiController::class, 'store']);
    Route::put('/sandi/{id}', [SandiController::class, 'update']);
    Route::delete('/sandi/{id}', [SandiController::class, 'destroy']);

    // Periode Pengepulan (Ketua & Bendahara)
    Route::post('/periode/{id}/tarif', [PeriodeController::class, 'updateTarif']);
    Route::post('/periode/{id}/finalisasi', [PeriodeController::class, 'finalisasi']);
});

// ===== Portal Role UI View =====
Route::get('/portal/{role}/{page}', function () {
    return view('bss');
})->whereIn('role', ['nasabah', 'petugas', 'bendahara', 'admin', 'ketua'])
    ->whereIn('page', [
        'dashboard',
        'buku-tabungan',
        'pencairan',
        'harga-acuan',
        'profil',
        'input-setoran',
        'riwayat-setoran',
        'pendaftaran',
        'periode',
        'kas',
        'impor',
        'laporan',
        'pengguna',
        'audit',
        'pengesahan',
        'buku-kas',
    ]);

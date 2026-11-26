<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('bss');
});

Route::get('/{page}', function () {
    return view('bss');
})->whereIn('page', ['daftar', 'cara-daftar', 'profil', 'harga-acuan', 'masuk']);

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

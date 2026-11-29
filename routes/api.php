<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BukuTabunganController;
use App\Http\Controllers\Api\V1\DanaTabunganController;
use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\KasController;
use App\Http\Controllers\Api\V1\KoreksiController;
use App\Http\Controllers\Api\V1\LaporanController;
use App\Http\Controllers\Api\V1\PencairanController;
use App\Http\Controllers\Api\V1\PeriodeController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\SandiController;
use App\Http\Controllers\Api\V1\SetoranController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:api-otp');
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:api-otp');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:api-otp');

        Route::middleware(['auth:sanctum', 'api.active'])->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });
    });

    // Pendaftaran Publik
    Route::post('/registrations', [RegistrationController::class, 'store']);

    // Protected API Routes
    Route::middleware(['auth:sanctum', 'api.active'])->group(function () {
        // Pendaftaran (Bendahara)
        Route::middleware('api.role:bendahara')->prefix('registrations')->group(function () {
            Route::get('/', [RegistrationController::class, 'index']);
            Route::get('/{id}', [RegistrationController::class, 'show']);
            Route::get('/{id}/bukti-bayar', [RegistrationController::class, 'buktiBayar']);
            Route::post('/{id}/verify', [RegistrationController::class, 'verify']);
            Route::post('/{id}/reject', [RegistrationController::class, 'reject']);
        });

        // Pengguna, Sandi, Impor, Koreksi & Audit (Admin)
        Route::middleware('api.role:admin')->group(function () {
            Route::prefix('users')->group(function () {
                Route::get('/', [UserController::class, 'index']);
                Route::post('/', [UserController::class, 'store']);
                Route::patch('/{id}', [UserController::class, 'update']);
                Route::patch('/{id}/status', [UserController::class, 'updateStatus']);
                Route::post('/{id}/reset-password', [UserController::class, 'resetPassword']);
            });

            Route::prefix('imports')->group(function () {
                Route::post('/preview', [ImportController::class, 'preview']);
                Route::post('/confirm', [ImportController::class, 'confirm']);
                Route::get('/logs', [ImportController::class, 'logs']);
            });

            Route::get('/koreksi-tabungan', [KoreksiController::class, 'index']);
            Route::post('/koreksi-tabungan', [KoreksiController::class, 'store']);
            Route::get('/audit-logs', [AuditLogController::class, 'index']);
        });

        // Sandi & Harga Sampah
        Route::get('/sandi', [SandiController::class, 'index']);
        Route::middleware('api.role:admin')->prefix('sandi')->group(function () {
            Route::post('/', [SandiController::class, 'store']);
            Route::patch('/{id}', [SandiController::class, 'update']);
            Route::patch('/{id}/status', [SandiController::class, 'updateStatus']);
        });

        // Nasabah Search & Setoran (Petugas Piket)
        Route::middleware('api.role:petugas_piket')->group(function () {
            Route::get('/nasabah/search', [SetoranController::class, 'searchNasabah']);
            Route::get('/setoran', [SetoranController::class, 'index']);
            Route::post('/setoran', [SetoranController::class, 'store']);
            Route::post('/setoran/{id}/void', [SetoranController::class, 'void']);
        });

        // Periode Pengepulan
        Route::middleware('api.role:petugas_piket,bendahara,ketua')->group(function () {
            Route::get('/periode/current-accumulation', [PeriodeController::class, 'currentAccumulation']);
        });
        Route::middleware('api.role:bendahara,ketua')->group(function () {
            Route::get('/periode', [PeriodeController::class, 'index']);
            Route::get('/periode/{id}', [PeriodeController::class, 'show']);

            Route::prefix('laporan')->group(function () {
                Route::get('/rekap', [LaporanController::class, 'rekap']);
                Route::get('/saldo-tabungan', [LaporanController::class, 'saldoTabungan']);
                Route::get('/export', [LaporanController::class, 'export']);
            });
        });
        Route::middleware('api.role:ketua')->group(function () {
            Route::put('/periode/{id}/tarif/{sandiId}', [PeriodeController::class, 'updateTarif']);
            Route::post('/periode/{id}/finalize', [PeriodeController::class, 'finalize']);
        });

        // Buku Tabungan & Pencairan (Nasabah)
        Route::middleware('api.role:nasabah')->group(function () {
            Route::get('/tabungan/me', [BukuTabunganController::class, 'me']);
            Route::get('/tabungan/me/riwayat', [BukuTabunganController::class, 'riwayat']);
            Route::get('/tabungan/me/menunggu-pengepulan', [BukuTabunganController::class, 'menungguPengepulan']);

            Route::post('/pencairan', [PencairanController::class, 'store']);
            Route::get('/pencairan/me', [PencairanController::class, 'myIndex']);
        });

        // Pencairan, Kas BSS & Dana Tabungan (Bendahara)
        Route::middleware('api.role:bendahara')->group(function () {
            Route::prefix('pencairan')->group(function () {
                Route::get('/', [PencairanController::class, 'index']);
                Route::post('/{id}/approve', [PencairanController::class, 'approve']);
                Route::post('/{id}/reject', [PencairanController::class, 'reject']);
                Route::post('/serah-terima/lookup', [PencairanController::class, 'lookup'])
                    ->middleware('throttle:api-serah-terima');
                Route::post('/{id}/serah-terima/confirm', [PencairanController::class, 'confirmSerahTerima']);
            });

            Route::prefix('kas')->group(function () {
                Route::get('/', [KasController::class, 'index']);
                Route::post('/', [KasController::class, 'store']);
                Route::patch('/{id}', [KasController::class, 'update']);
                Route::delete('/{id}', [KasController::class, 'destroy']);
                Route::post('/penyesuaian', [KasController::class, 'penyesuaian']);
            });

            Route::prefix('dana-tabungan')->group(function () {
                Route::get('/summary', [DanaTabunganController::class, 'summary']);
                Route::get('/nasabah', [DanaTabunganController::class, 'nasabah']);
                Route::get('/nasabah/{id}', [DanaTabunganController::class, 'showNasabah']);
                Route::get('/mutasi', [DanaTabunganController::class, 'mutasi']);
            });
        });
    });
});

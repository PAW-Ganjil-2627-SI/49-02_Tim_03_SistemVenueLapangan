<?php

use App\Http\Controllers\Api\AreaApiController;
use App\Http\Controllers\Api\InstrukturApiController;
use App\Http\Controllers\Api\LapanganApiController;
use App\Http\Controllers\Api\PelangganApiController;
use App\Http\Controllers\Api\PemesananApiController;
use App\Models\Area;
use App\Models\Instruktur;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pemesanan;
use Illuminate\Support\Facades\Route;

Route::get('/ringkasan', function () {
    return response()->json([
        'success' => true,
        'message' => 'Ringkasan data sistem venue berhasil diambil.',
        'data'    => [
            'areas'       => Area::count(),
            'lapangans'   => Lapangan::count(),
            'pemesanans'  => Pemesanan::count(),
            'pelanggans'  => Pelanggan::count(),
            'instrukturs' => Instruktur::count(),
        ],
    ], 200);
})->name('api.ringkasan');

Route::apiResource('areas', AreaApiController::class)->names('api.areas');
Route::get('areas/{area}/lapangans', [AreaApiController::class, 'lapangans'])->name('api.areas.lapangans');

Route::apiResource('lapangans', LapanganApiController::class)->names('api.lapangans');
Route::apiResource('pemesanans', PemesananApiController::class)->names('api.pemesanans');
Route::apiResource('pelanggans', PelangganApiController::class)->names('api.pelanggans');
Route::apiResource('instrukturs', InstrukturApiController::class)->names('api.instrukturs');

<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Division;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\AchievementController;

Route::get('/divisions', function () {
    return response()->json([
        'divisions' => Division::select('id', 'name')->get(),
    ]);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
});

// Endpoint khusus Admin
Route::middleware(['auth:sanctum', 'role:admin'])->get('/admin/access', function (Request $request) {
    return response()->json([
        'message' => 'Akses Admin berhasil.',
        'user' => $request->user(),
    ]);
});

// Endpoint khusus Pengurus
Route::middleware(['auth:sanctum', 'role:pengurus'])->get('/pengurus/access', function (Request $request) {
    return response()->json([
        'message' => 'Akses Pengurus berhasil.',
        'user' => $request->user(),
    ]);
});

// Endpoint khusus Anggota
Route::middleware(['auth:sanctum', 'role:anggota'])->get('/anggota/access', function (Request $request) {
    return response()->json([
        'message' => 'Akses Anggota berhasil.',
        'user' => $request->user(),
    ]);
});

// API Manajemen Jadwal Dinas
Route::middleware('auth:sanctum')->group(function () {

    // Admin, Pengurus, dan Anggota
    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{event}', [EventController::class, 'show']);

    // Admin dan Pengurus
    Route::middleware('role:admin,pengurus')->group(function () {
        Route::post('/events', [EventController::class, 'store']);
        Route::put('/events/{event}', [EventController::class, 'update']);
        Route::delete('/events/{event}', [EventController::class, 'destroy']);
    });
});


// API Manajemen Prestasi
Route::middleware('auth:sanctum')->group(function () {

    // Semua role dapat melihat data sesuai kewenangannya
    Route::get('/achievements', [AchievementController::class, 'index']);
    Route::get('/achievements/{achievement}', [AchievementController::class, 'show']);

    // Khusus Anggota untuk mengajukan prestasi
    Route::middleware('role:anggota')->group(function () {
        Route::post('/achievements', [AchievementController::class, 'store']);
    });

    // Khusus Admin dan Pengurus untuk memeriksa prestasi
    // Khusus Admin dan Pengurus untuk mengelola prestasi
    Route::middleware('role:admin,pengurus')->group(function () {

        // Mengedit prestasi
        Route::put('/achievements/{achievement}', [
            AchievementController::class,
            'update'
        ]);

        // Menghapus prestasi
        Route::delete('/achievements/{achievement}', [
            AchievementController::class,
            'destroy'
        ]);

        // Memeriksa pengajuan prestasi
        Route::put('/achievements/{achievement}/review', [
            AchievementController::class,
            'review'
        ]);
    });
});

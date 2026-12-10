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


// API Manajemen Jadwal Dinas
Route::middleware('auth:sanctum')->group(function () {

    // API Profil Pengguna
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Semua role dapat melihat jadwal sesuai kewenangannya
    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{event}', [EventController::class, 'show']);

    // Admin dan Pengurus dapat mengelola jadwal
    Route::middleware('role:admin,pengurus')->group(function () {
        Route::post('/events', [EventController::class, 'store']);
        Route::put('/events/{event}', [EventController::class, 'update']);
        Route::delete('/events/{event}', [EventController::class, 'destroy']);
    });
});


// API Manajemen Prestasi
Route::middleware('auth:sanctum')->group(function () {

    // Semua role dapat melihat prestasi sesuai kewenangannya
    Route::get('/achievements', [AchievementController::class, 'index']);
    Route::get('/achievements/{achievement}', [AchievementController::class, 'show']);

    // Admin dan Pengurus dapat mengambil daftar anggota
    Route::middleware('role:admin,pengurus')->group(function () {

        Route::get('/achievement-members', [
            AchievementController::class,
            'members'
        ]);

        // Menambahkan prestasi untuk anggota
        Route::post('/achievements', [
            AchievementController::class,
            'store'
        ]);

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

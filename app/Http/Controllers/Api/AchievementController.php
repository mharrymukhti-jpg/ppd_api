<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AchievementController extends Controller
{
    // Menampilkan semua prestasi sesuai role
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Achievement::with([
            'user',
            'division',
            'reviewer',
        ])->latest();

        // Anggota hanya melihat prestasi miliknya
        if ($user->role === 'anggota') {
            $query->where('user_id', $user->id);
        }

        // Admin dan Pengurus melihat semua prestasi
        return response()->json([
            'message' => 'Daftar prestasi berhasil diambil.',
            'achievements' => $query->get(),
        ]);
    }

    // Anggota mengajukan prestasi
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'anggota') {
            return response()->json([
                'message' => 'Hanya Anggota yang dapat mengajukan prestasi.',
            ], 403);
        }

        if (!$user->division_id) {
            return response()->json([
                'message' => 'Akun Anggota belum memiliki divisi.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'achievement_date' => 'required|date',
            'proof' => 'nullable|string|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data prestasi tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $data['user_id'] = $user->id;
        $data['division_id'] = $user->division_id;
        $data['status'] = 'pending';

        $achievement = Achievement::create($data);

        return response()->json([
            'message' => 'Pengajuan prestasi berhasil dikirim.',
            'achievement' => $achievement->load([
                'user',
                'division',
                'reviewer',
            ]),
        ], 201);
    }

    // Melihat detail prestasi
    public function show(Request $request, Achievement $achievement)
    {
        $user = $request->user();

        // Anggota hanya boleh melihat prestasi miliknya
        if (
            $user->role === 'anggota' &&
            (int) $achievement->user_id !== (int) $user->id
        ) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        // Admin dan Pengurus dapat melihat semua prestasi
        return response()->json([
            'message' => 'Detail prestasi berhasil diambil.',
            'achievement' => $achievement->load([
                'user',
                'division',
                'reviewer',
            ]),
        ]);
    }

    // Admin dan Pengurus mengedit prestasi
    public function update(Request $request, Achievement $achievement)
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'pengurus'], true)) {
            return response()->json([
                'message' => 'Hanya Admin dan Pengurus yang dapat mengedit prestasi.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'achievement_date' => 'required|date',
            'proof' => 'nullable|string|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data prestasi tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $achievement->update($validator->validated());

        return response()->json([
            'message' => 'Prestasi berhasil diperbarui.',
            'achievement' => $achievement->fresh()->load([
                'user',
                'division',
                'reviewer',
            ]),
        ]);
    }

    // Admin dan Pengurus menghapus prestasi
    public function destroy(Request $request, Achievement $achievement)
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'pengurus'], true)) {
            return response()->json([
                'message' => 'Hanya Admin dan Pengurus yang dapat menghapus prestasi.',
            ], 403);
        }

        $achievement->delete();

        return response()->json([
            'message' => 'Prestasi berhasil dihapus.',
        ]);
    }

    // Admin dan Pengurus memeriksa pengajuan
    public function review(Request $request, Achievement $achievement)
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'pengurus'], true)) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        if ($achievement->status !== 'pending') {
            return response()->json([
                'message' => 'Pengajuan ini sudah diperiksa.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:approved,rejected',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Status pemeriksaan tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $achievement->update([
            'status' => $request->status,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Pengajuan prestasi berhasil diperiksa.',
            'achievement' => $achievement->fresh()->load([
                'user',
                'division',
                'reviewer',
            ]),
        ]);
    }
}

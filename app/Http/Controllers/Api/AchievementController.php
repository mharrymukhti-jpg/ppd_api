<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class AchievementController extends Controller
{
    // Menampilkan prestasi sesuai role pengguna
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Achievement::with([
            'user',
            'division',
            'reviewer',
        ])->latest();

        if ($user->role === 'pengurus') {
            $query->where('division_id', $user->division_id);
        } elseif ($user->role === 'anggota') {
            $query->where('user_id', $user->id);
        }

        return response()->json([
            'message' => 'Daftar prestasi berhasil diambil.',
            'achievements' => $query->get(),
        ]);
    }

    // Mengambil daftar anggota untuk pilihan pemilik prestasi
    public function members(Request $request)
    {
        $user = $request->user();

        $query = User::where('role', 'anggota')
            ->with('division:id,name')
            ->select('id', 'name', 'email', 'division_id');

        if ($user->role === 'pengurus') {
            if (!$user->division_id) {
                return response()->json([
                    'message' => 'Akun Pengurus belum memiliki divisi.',
                ], 403);
            }

            $query->where('division_id', $user->division_id);
        } elseif ($user->role === 'admin') {
            if ($request->filled('division_id')) {
                $validator = Validator::make($request->all(), [
                    'division_id' => 'required|exists:divisions,id',
                ]);

                if ($validator->fails()) {
                    return response()->json([
                        'message' => 'Divisi tidak valid.',
                        'errors' => $validator->errors(),
                    ], 422);
                }

                $query->where('division_id', $request->division_id);
            }
        } else {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        return response()->json([
            'message' => 'Daftar anggota berhasil diambil.',
            'members' => $query->orderBy('name')->get(),
        ]);
    }

    // Admin dan Pengurus menambahkan prestasi untuk anggota
    public function store(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'pengurus'], true)) {
            return response()->json([
                'message' => 'Hanya Admin dan Pengurus yang dapat menambahkan prestasi.',
            ], 403);
        }

        if ($user->role === 'pengurus' && !$user->division_id) {
            return response()->json([
                'message' => 'Akun Pengurus belum memiliki divisi.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'achievement_date' => 'required|date',
            'proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data prestasi tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $member = User::findOrFail($request->user_id);

        if ($member->role !== 'anggota') {
            return response()->json([
                'message' => 'Pemilik prestasi harus merupakan akun Anggota.',
            ], 422);
        }

        if (
            $user->role === 'pengurus' &&
            (int) $member->division_id !== (int) $user->division_id
        ) {
            return response()->json([
                'message' => 'Anda hanya dapat menambahkan prestasi untuk anggota divisi sendiri.',
            ], 403);
        }

        if (!$member->division_id) {
            return response()->json([
                'message' => 'Anggota yang dipilih belum memiliki divisi.',
            ], 422);
        }

        $data = $validator->validated();

        // Simpan foto dokumentasi jika ada
        if ($request->hasFile('proof')) {
            $data['proof'] = $request->file('proof')
                ->store('achievement-proofs', 'public');
        } else {
            $data['proof'] = null;
        }

        $data['division_id'] = $member->division_id;
        $data['status'] = 'approved';
        $data['reviewed_by'] = $user->id;
        $data['reviewed_at'] = now();

        $achievement = Achievement::create($data);

        return response()->json([
            'message' => 'Prestasi berhasil ditambahkan.',
            'achievement' => $achievement->load([
                'user',
                'division',
                'reviewer',
            ]),
        ], 201);
    }

    // Melihat detail prestasi sesuai kewenangan
    public function show(Request $request, Achievement $achievement)
    {
        $user = $request->user();

        if (
            $user->role === 'anggota' &&
            (int) $achievement->user_id !== (int) $user->id
        ) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        if (
            $user->role === 'pengurus' &&
            (int) $achievement->division_id !== (int) $user->division_id
        ) {
            return response()->json([
                'message' => 'Anda hanya dapat melihat prestasi divisi sendiri.',
            ], 403);
        }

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
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        if (
            $user->role === 'pengurus' &&
            (int) $achievement->division_id !== (int) $user->division_id
        ) {
            return response()->json([
                'message' => 'Anda hanya dapat mengedit prestasi divisi sendiri.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'achievement_date' => 'required|date',
            'proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data prestasi tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('proof')) {
            $fotoLama = $achievement->proof;

            $data['proof'] = $request->file('proof')
                ->store('achievement-proofs', 'public');

            if ($fotoLama) {
                Storage::disk('public')->delete($fotoLama);
            }
        }

        $achievement->update($data);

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
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        if (
            $user->role === 'pengurus' &&
            (int) $achievement->division_id !== (int) $user->division_id
        ) {
            return response()->json([
                'message' => 'Anda hanya dapat menghapus prestasi divisi sendiri.',
            ], 403);
        }

        $achievement->delete();

        return response()->json([
            'message' => 'Prestasi berhasil dihapus.',
        ]);
    }

    // Admin dan Pengurus memeriksa pengajuan prestasi
    public function review(Request $request, Achievement $achievement)
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'pengurus'], true)) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        if (
            $user->role === 'pengurus' &&
            (int) $achievement->division_id !== (int) $user->division_id
        ) {
            return response()->json([
                'message' => 'Anda hanya dapat memeriksa prestasi divisi sendiri.',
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

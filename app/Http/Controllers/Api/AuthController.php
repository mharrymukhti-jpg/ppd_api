<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    // Register
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'division_id' => 'required|exists:divisions,id',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'division_id' => $validated['division_id'],
            'password' => $validated['password'],
            'role' => 'anggota',
        ]);

        $token = $user->createToken('ppd-mobile')->plainTextToken;

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'user' => $user->load('division'),
            'token' => $token,
        ], 201);
    }

    // Login
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        $token = $user->createToken('ppd-mobile')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => $user->load('division'),
            'token' => $token,
        ]);
    }

    // Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
    public function profile(Request $request)
    {
        $user = $request->user()->load('division');

        return response()->json([
            'user' => $user,
            'profile_photo_url' => $user->profile_photo_path
                ? '/storage/' . $user->profile_photo_path
                : null,
        ]);
    }

    // Memperbarui profil pengguna
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,

            'phone' => 'sometimes|nullable|string|max:20',
            'birth_place' => 'sometimes|nullable|string|max:100',
            'birth_date' => 'sometimes|nullable|date|before_or_equal:today',
            'gender' => 'sometimes|nullable|in:Laki-laki,Perempuan',
            'address' => 'sometimes|nullable|string|max:1000',
            'city' => 'sometimes|nullable|string|max:100',
            'province' => 'sometimes|nullable|string|max:100',

            'profile_photo' => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Menghapus file dari data yang akan disimpan sebagai kolom biasa
        unset($validated['profile_photo']);

        $fotoLama = $user->profile_photo_path;

        // Upload foto baru jika pengguna memilih foto
        if ($request->hasFile('profile_photo')) {
            $fotoBaru = $request->file('profile_photo')
                ->store('profile-photos', 'public');

            $validated['profile_photo_path'] = $fotoBaru;
        }

        // Memperbarui data pengguna
        $user->update($validated);

        // Menghapus foto lama setelah foto baru berhasil disimpan
        if (
            $request->hasFile('profile_photo') &&
            $fotoLama &&
            Storage::disk('public')->exists($fotoLama)
        ) {
            Storage::disk('public')->delete($fotoLama);
        }

        $user->load('division');

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => $user,
            'profile_photo_url' => $user->profile_photo_path
                ? '/storage/' . $user->profile_photo_path
                : null,
        ]);
    }
}

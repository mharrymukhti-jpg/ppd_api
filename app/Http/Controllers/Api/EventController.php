<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EventController extends Controller
{
    // Menampilkan daftar jadwal
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Event::with(['division', 'creator'])
            ->orderBy('start_at', 'asc');

        // Pengurus dan Anggota hanya melihat jadwal divisinya
        if ($user->role !== 'admin') {
            $query->where('division_id', $user->division_id);
        }

        return response()->json([
            'message' => 'Daftar jadwal berhasil diambil.',
            'events' => $query->get(),
        ]);
    }

    // Menambahkan jadwal
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'pengurus' && !$user->division_id) {
            return response()->json([
                'message' => 'Akun Pengurus belum memiliki divisi.',
            ], 403);
        }

        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'location' => 'required|string|max:255',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
        ];

        if ($user->role === 'admin') {
            $rules['division_id'] = 'required|exists:divisions,id';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data jadwal tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        // Pengurus hanya dapat membuat jadwal untuk divisinya
        $data['division_id'] = $user->role === 'admin'
            ? $data['division_id']
            : $user->division_id;

        $data['created_by'] = $user->id;

        $event = Event::create($data);

        return response()->json([
            'message' => 'Jadwal berhasil ditambahkan.',
            'event' => $event->load(['division', 'creator']),
        ], 201);
    }

    // Menampilkan detail jadwal
    public function show(Request $request, Event $event)
    {
        $user = $request->user();

        if (
            $user->role !== 'admin' &&
            $event->division_id !== $user->division_id
        ) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        return response()->json([
            'message' => 'Detail jadwal berhasil diambil.',
            'event' => $event->load(['division', 'creator']),
        ]);
    }

    // Mengubah jadwal
    public function update(Request $request, Event $event)
    {
        $user = $request->user();

        if (
            $user->role !== 'admin' &&
            $event->division_id !== $user->division_id
        ) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'location' => 'required|string|max:255',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
        ];

        if ($user->role === 'admin') {
            $rules['division_id'] = 'required|exists:divisions,id';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data jadwal tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        // Divisi Pengurus tidak dapat diubah melalui request
        if ($user->role === 'pengurus') {
            $data['division_id'] = $user->division_id;
        }

        $event->update($data);

        return response()->json([
            'message' => 'Jadwal berhasil diperbarui.',
            'event' => $event->fresh()->load(['division', 'creator']),
        ]);
    }

    // Menghapus jadwal
    public function destroy(Request $request, Event $event)
    {
        $user = $request->user();

        if (
            $user->role !== 'admin' &&
            $event->division_id !== $user->division_id
        ) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses.',
            ], 403);
        }

        $event->delete();

        return response()->json([
            'message' => 'Jadwal berhasil dihapus.',
        ]);
    }
}

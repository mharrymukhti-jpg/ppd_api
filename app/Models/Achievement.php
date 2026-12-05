<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Achievement extends Model
{
    protected $fillable = [
        'title',
        'description',
        'achievement_date',
        'proof',
        'user_id',
        'division_id',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'achievement_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    // Anggota yang mengajukan prestasi
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Divisi pemilik prestasi
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    // Pengurus atau Admin yang memeriksa
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peminjaman extends Model
{
    use HasFactory;

    protected $table = 'peminjaman';

    protected $fillable = [
        'user_id', 'buku_id', 'dipinjam_pada', 'jatuh_tempo', 'dikembalikan_pada',
    ];

    protected function casts(): array
    {
        return [
            'dipinjam_pada' => 'datetime',
            'jatuh_tempo' => 'date:Y-m-d',
            'dikembalikan_pada' => 'datetime',

        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }

    // Pinjaman aktif = belum dikembalikan (definisi yang sama dengan PRD)
    public function scopeAktif($query)
    {
        return $query->whereNull('dikembalikan_pada');
    }
}

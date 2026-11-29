<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    private const MAKS_PINJAMAN_AKTIF = 3;
    private const LAMA_PINJAM_HARI = 7;

    public function store(Request $request)
    {
        $data = $request->validate([
            'buku_id' => 'required|integer|exists:bukus,id',
        ]);

        $userId = $request->user()->id;

        $peminjaman = DB::transaction(function () use ($data, $userId) {
            // Kunci baris user: request bersamaan dari user yang sama jadi antre,
            // supaya hitungan pinjaman aktif tidak dibaca dua kali dengan angka lama.
            User::whereKey($userId)->lockForUpdate()->first();

            // Kunci baris buku: stok terakhir tidak bisa dipinjam dua orang sekaligus.
            $buku = Buku::whereKey($data['buku_id'])->lockForUpdate()->first();

            if ($buku->stok < 1) {
                throw ValidationException::withMessages([
                    'buku_id' => 'Stok buku habis.',
                ]);
            }

            $aktif = Peminjaman::where('user_id', $userId)->aktif();

            if ((clone $aktif)->count() >= self::MAKS_PINJAMAN_AKTIF) {
                throw ValidationException::withMessages([
                    'buku_id' => 'Maksimal ' . self::MAKS_PINJAMAN_AKTIF . ' buku yang sedang dipinjam.',
                ]);
            }

            if ((clone $aktif)->where('buku_id', $buku->id)->exists()) {
                throw ValidationException::withMessages([
                    'buku_id' => 'Buku ini masih kamu pinjam.',
                ]);
            }

            $buku->decrement('stok');

            return Peminjaman::create([
                'user_id' => $userId,
                'buku_id' => $buku->id,
                'dipinjam_pada' => now(),
                'jatuh_tempo' => now()->addDays(self::LAMA_PINJAM_HARI)->toDateString(),
            ]);
        });

        Log::info('Buku dipinjam', [
            'actor' => 'user:' . $userId,
            'action' => 'peminjaman.create',
            'reason' => 'permintaan_pengguna',
            'peminjaman_id' => $peminjaman->id,
        ]);

        return response()->json(['message' => 'Buku dipinjam', 'data' => $peminjaman], 201);
    }
}

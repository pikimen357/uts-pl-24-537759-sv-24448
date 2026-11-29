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

        public function index(Request $request)
    {
        $data = Peminjaman::where('user_id', $request->user()->id)
            ->latest('dipinjam_pada')
            ->get();

        return response()->json(['data' => $data]);
    }

    public function kembali(Request $request, Peminjaman $peminjaman)
    {
        $userId = $request->user()->id;

        // 403 dicek lebih dulu daripada 422, supaya user lain tidak bisa
        // mengintip status pinjaman yang bukan miliknya.
        if ((int) $peminjaman->user_id !== (int) $userId) {
            Log::warning('Pengembalian ditolak: bukan peminjam', [
                'actor' => 'user:' . $userId,
                'action' => 'peminjaman.kembali',
                'reason' => 'bukan_pemilik',
                'peminjaman_id' => $peminjaman->id,
            ]);

            abort(403, 'Pinjaman ini bukan milikmu.');
        }

        $hasil = DB::transaction(function () use ($peminjaman) {
            // Kunci baris pinjaman: dua request pengembalian bersamaan
            // tidak boleh sama-sama menambah stok.
            $p = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->first();

            if ($p->dikembalikan_pada !== null) {
                throw ValidationException::withMessages([
                    'peminjaman' => 'Buku ini sudah dikembalikan.',
                ]);
            }

            Buku::whereKey($p->buku_id)->lockForUpdate()->first()->increment('stok');
            $p->update(['dikembalikan_pada' => now()]);

            return $p;
        });

        Log::info('Buku dikembalikan', [
            'actor' => 'user:' . $userId,
            'action' => 'peminjaman.kembali',
            'reason' => 'permintaan_pengguna',
            'peminjaman_id' => $hasil->id,
        ]);

        return response()->json(['message' => 'Buku dikembalikan', 'data' => $hasil]);
    }
}

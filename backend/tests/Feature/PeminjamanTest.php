<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PeminjamanTest extends TestCase
{
    use RefreshDatabase;

    // AC3: user sudah punya 3 pinjaman aktif, permintaan ke-4 ditolak 422,
    // dan stok buku tidak berubah.
    public function test_pinjaman_ke_4_ditolak_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Peminjaman::factory()->count(3)->create(['user_id' => $user->id]);

        $buku = Buku::factory()->create(['stok' => 5]);

        $this->postJson('/api/peminjaman', ['buku_id' => $buku->id])
            ->assertStatus(422);

        $this->assertSame(3, Peminjaman::where('user_id', $user->id)->aktif()->count());
        $this->assertSame(5, $buku->fresh()->stok);
    }

    // AC1: pinjam buku stok >= 1 -> 201, stok berkurang 1, jatuh tempo +7 hari
    public function test_pinjam_buku_berhasil_201_stok_berkurang(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $buku = Buku::factory()->create(['stok' => 5]);

        $this->postJson('/api/peminjaman', ['buku_id' => $buku->id])
            ->assertStatus(201)
            ->assertJsonPath('data.jatuh_tempo', now()->addDays(7)->toDateString());

        $this->assertSame(4, $buku->fresh()->stok);
        $this->assertSame(1, Peminjaman::where('user_id', $user->id)->aktif()->count());
    }

    // AC2: stok 0 -> 422, tidak ada baris peminjaman baru
    public function test_pinjam_buku_stok_habis_ditolak_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $buku = Buku::factory()->create(['stok' => 0]);

        $this->postJson('/api/peminjaman', ['buku_id' => $buku->id])
            ->assertStatus(422);

        $this->assertSame(0, Peminjaman::count());
        $this->assertSame(0, $buku->fresh()->stok);
    }

    // AC4: buku yang masih dipinjam tidak boleh dipinjam lagi -> 422
    public function test_pinjam_buku_yang_sama_ditolak_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $buku = Buku::factory()->create(['stok' => 5]);
        Peminjaman::factory()->create(['user_id' => $user->id, 'buku_id' => $buku->id]);

        $this->postJson('/api/peminjaman', ['buku_id' => $buku->id])
            ->assertStatus(422);

        $this->assertSame(5, $buku->fresh()->stok);
        $this->assertSame(1, Peminjaman::where('user_id', $user->id)->count());
    }

    // AC5: mengembalikan pinjaman milik user lain -> 403, stok tidak berubah
    public function test_kembalikan_pinjaman_user_lain_ditolak_403(): void
    {
        $pemilik = User::factory()->create();
        $penyusup = User::factory()->create();
        $buku = Buku::factory()->create(['stok' => 4]);
        $pinjaman = Peminjaman::factory()->create([
            'user_id' => $pemilik->id,
            'buku_id' => $buku->id,
        ]);

        Sanctum::actingAs($penyusup);

        $this->patchJson("/api/peminjaman/{$pinjaman->id}/kembali")
            ->assertStatus(403);

        $this->assertSame(4, $buku->fresh()->stok);
        $this->assertNull($pinjaman->fresh()->dikembalikan_pada);
    }

    // AC6: mengembalikan pinjaman yang sudah dikembalikan -> 422, stok tidak berubah
    public function test_kembalikan_dua_kali_ditolak_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $buku = Buku::factory()->create(['stok' => 5]);
        $pinjaman = Peminjaman::factory()->create([
            'user_id' => $user->id,
            'buku_id' => $buku->id,
            'dikembalikan_pada' => now(),
        ]);

        $this->patchJson("/api/peminjaman/{$pinjaman->id}/kembali")
            ->assertStatus(422);

        $this->assertSame(5, $buku->fresh()->stok);
    }

    // AC7: mengembalikan pinjaman sendiri pertama kali -> 200, stok +1, tanggal terisi
    public function test_kembalikan_pinjaman_sendiri_berhasil_200(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $buku = Buku::factory()->create(['stok' => 4]);
        $pinjaman = Peminjaman::factory()->create([
            'user_id' => $user->id,
            'buku_id' => $buku->id,
        ]);

        $this->patchJson("/api/peminjaman/{$pinjaman->id}/kembali")
            ->assertOk();

        $this->assertSame(5, $buku->fresh()->stok);
        $this->assertNotNull($pinjaman->fresh()->dikembalikan_pada);
    }

    // Daftar pinjaman hanya memuat milik user yang login
    public function test_daftar_pinjaman_hanya_milik_sendiri(): void
    {
        $user = User::factory()->create();
        $lain = User::factory()->create();
        Peminjaman::factory()->count(2)->create(['user_id' => $user->id]);
        Peminjaman::factory()->count(3)->create(['user_id' => $lain->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/peminjaman')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}

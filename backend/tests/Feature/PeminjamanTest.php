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
}

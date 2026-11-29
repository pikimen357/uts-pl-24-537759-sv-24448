<?php

namespace Database\Factories;

use App\Models\Peminjaman;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Buku;
use App\Models\User;

/**
 * @extends Factory<Peminjaman>
 */
class PeminjamanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'buku_id' => Buku::factory(),
            'dipinjam_pada' => now(),
            'jatuh_tempo' => now()->addDays(7)->toDateString(),
            'dikembalikan_pada' => null,
        ];
    }
}

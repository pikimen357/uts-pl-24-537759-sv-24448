<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('buku_id')->constrained('bukus')->restrictOnDelete();
            $table->timestamp('dipinjam_pada');
            $table->date('jatuh_tempo');
            $table->timestamp('dikembalikan_pada')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'dikembalikan_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
